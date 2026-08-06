<?php

namespace Modules\SuperPdp\Services;

use Illuminate\Support\Facades\Cache;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpHttpException;
use RuntimeException;
use Throwable;

class SuperPdpOutgoingSubmissionService
{
    public function __construct(private readonly SuperPdpSyncRepository $syncRepository) {}

    public function submit(SuperPdpInvoiceSync $sync, SuperPdpClient $client, bool $pollEvents = true): SuperPdpInvoiceSync
    {
        return Cache::lock('superpdp:submit:'.$sync->id, 120)->block(5, function () use ($sync, $client, $pollEvents) {
            return $this->submitLocked($sync->fresh(), $client, $pollEvents);
        });
    }

    private function submitLocked(SuperPdpInvoiceSync $sync, SuperPdpClient $client, bool $pollEvents): SuperPdpInvoiceSync
    {
        $this->assertConfiguredCompany($sync);

        // A second click or retry after a successful response is a no-op. This is
        // intentionally checked under the submission lock, before any API call.
        if ($sync->superpdp_invoice_id || $sync->submitted_at) {
            return $sync;
        }

        $artifact = $this->artifactFor($sync);
        $processingRule = $sync->processing_rule ?: config('superpdp.default_processing_rule');

        $preCheckBypassed = false;

        try {
            $invoice = $this->createInvoice($client, $sync, $artifact, $processingRule);
        } catch (SuperPdpHttpException $e) {
            if (! $this->canBypassBrokenSuffixedAddressPreCheck($client, $sync, $e)) {
                throw $e;
            }

            $invoice = $this->createInvoice($client, $sync, $artifact, $processingRule, disablePreCheck: true);
            $preCheckBypassed = true;
        }

        $sync = $this->syncRepository->recordOutgoingSubmission(
            sync: $sync,
            invoice: $invoice,
            artifactPath: $artifact['path'],
            artifactHash: $artifact['hash'],
            metadata: [
                'format' => $artifact['format'],
                'mime_type' => $artifact['mime_type'],
                'provider_pre_check_bypassed' => $preCheckBypassed,
            ],
        );

        if ($pollEvents && $sync->superpdp_invoice_id) {
            try {
                $events = $client->listInvoiceEvents((int) $sync->superpdp_invoice_id);
                $this->syncRepository->recordEvents($sync, $events);
                $sync = $sync->fresh();
            } catch (Throwable) {
                // Submission already succeeded and is durably recorded. Event
                // polling is recoverable through the manual refresh action.
            }
        }

        return $sync;
    }

    private function createInvoice(
        SuperPdpClient $client,
        SuperPdpInvoiceSync $sync,
        array $artifact,
        ?string $processingRule,
        bool $disablePreCheck = false,
    ): array {
        return $client->createInvoiceFromFile(
            path: $artifact['path'],
            mimeType: $artifact['mime_type'],
            externalId: (string) $sync->external_id,
            processingRule: $processingRule,
            disablePreCheck: $disablePreCheck,
        );
    }

    private function canBypassBrokenSuffixedAddressPreCheck(
        SuperPdpClient $client,
        SuperPdpInvoiceSync $sync,
        SuperPdpHttpException $exception,
    ): bool {
        if ($exception->status !== 400) {
            return false;
        }

        $address = (string) data_get($sync->metadata, 'prepared.buyer_electronic_address', '');

        if (preg_match('/^0225:(\d{9})_[^\s:]+$/u', $address, $matches) !== 1) {
            return false;
        }

        $body = json_decode($exception->responseBody, true);
        $message = is_array($body) && is_string($body['message'] ?? null) ? $body['message'] : '';

        if (
            ! str_contains($message, 'receiver address <'.strtolower($address).'>')
            || ! str_contains($message, 'does not exist in peppol directory')
        ) {
            return false;
        }

        return collect($client->listFrenchDirectoryEntries($matches[1])['data'] ?? [])
            ->contains(fn ($entry) => is_array($entry)
                && ($entry['is_active'] ?? false) === true
                && ($entry['identifier'] ?? null) === $address);
    }

    public function artifactFor(SuperPdpInvoiceSync $sync): array
    {
        if ($sync->direction !== 'out') {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' is not an outgoing invoice.');
        }

        if (! in_array($sync->status, ['ready_to_submit', 'submission_failed'], true)) {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' is not ready for submission.');
        }

        if ($sync->superpdp_invoice_id || $sync->submitted_at) {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' has already been submitted.');
        }

        if (! $sync->external_id) {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' has no external_id.');
        }

        if (strlen((string) $sync->external_id) > 36) {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' has an external_id longer than 36 characters.');
        }

        $metadata = $sync->metadata ?? [];
        $converted = $metadata['converted'] ?? [];
        $validation = $metadata['validation'] ?? [];

        if (($validation['passed'] ?? null) !== true) {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' does not have a passed validation report.');
        }

        $format = (string) ($converted['format'] ?? '');
        $path = (string) ($converted['artifact_path'] ?? '');
        $expectedHash = (string) ($converted['artifact_hash'] ?? '');

        if ($format === '' || $path === '' || $expectedHash === '') {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' is missing converted artifact metadata.');
        }

        $mimeType = $this->mimeTypeForFormat($format);

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Converted SUPER PDP artifact is not readable: '.$path);
        }

        $actualHash = hash_file('sha256', $path);

        if ($actualHash === false || ! hash_equals($expectedHash, $actualHash)) {
            throw new RuntimeException('Converted SUPER PDP artifact hash mismatch for sync row '.$sync->id.'.');
        }

        return [
            'format' => $format,
            'path' => $path,
            'hash' => $actualHash,
            'mime_type' => $mimeType,
        ];
    }

    private function mimeTypeForFormat(string $format): string
    {
        return match ($format) {
            'cii', 'ubl' => 'application/xml',
            'factur-x' => 'application/pdf',
            default => throw new RuntimeException('Unsupported converted SUPER PDP artifact format: '.$format),
        };
    }

    private function assertConfiguredCompany(SuperPdpInvoiceSync $sync): void
    {
        $configuredCompanyId = (int) config('superpdp.invoiceshelf_company_id');

        if ($configuredCompanyId <= 0) {
            throw new RuntimeException('Set SUPERPDP_INVOICESHELF_COMPANY_ID before submitting invoices to SUPER PDP.');
        }

        if ((int) $sync->company_id !== $configuredCompanyId) {
            throw new RuntimeException('SUPER PDP sync row '.$sync->id.' does not belong to the configured InvoiceShelf company.');
        }
    }
}
