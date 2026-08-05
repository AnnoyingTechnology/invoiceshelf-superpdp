<?php

namespace Modules\SuperPdp\Services;

use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use RuntimeException;

class SuperPdpIncomingInvoiceService
{
    public function __construct(
        private readonly SuperPdpClient $client,
        private readonly SuperPdpSyncRepository $syncRepository,
        private readonly SuperPdpArtifactStore $artifactStore,
    ) {}

    public function stage(SuperPdpInvoiceSync $sync, ?array $knownEnvelope = null): SuperPdpInvoiceSync
    {
        if ($sync->direction !== 'in' || ! $sync->superpdp_invoice_id) {
            throw new RuntimeException('Only an incoming SUPER PDP sync row can be staged.');
        }

        if ($this->hasIntactArtifacts($sync)) {
            return $sync;
        }

        $sync = $this->syncRepository->markProcessingStarted($sync);
        $invoiceId = (int) $sync->superpdp_invoice_id;
        $envelope = $knownEnvelope ?? $this->client->getInvoice($invoiceId, 'en16931');
        $invoice = $envelope['en_invoice'] ?? $envelope;

        if (! is_array($invoice) || $invoice === []) {
            throw new RuntimeException('SUPER PDP invoice '.$invoiceId.' did not include EN16931 data.');
        }

        if (($envelope['direction'] ?? 'in') !== 'in') {
            throw new RuntimeException('SUPER PDP invoice '.$invoiceId.' is not incoming.');
        }

        $summary = $this->summary($invoice);
        $directory = rtrim((string) config('superpdp.incoming_artifact_path'), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.$invoiceId;
        $encoded = json_encode($envelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $jsonContents = $encoded.PHP_EOL;
        $jsonPath = $this->artifactStore->write($directory, 'invoice-'.$invoiceId.'-en16931.json', $jsonContents);
        $file = $this->client->getInvoiceFile($invoiceId, 'factur-x');
        $this->assertCleanPdf($file->contents);
        $pdfPath = $this->artifactStore->write($directory, 'invoice-'.$invoiceId.'-factur-x.pdf', $file->contents);

        return $this->syncRepository->recordIncomingArtifacts(
            sync: $sync,
            invoiceEnvelope: $envelope,
            jsonPath: $jsonPath,
            jsonHash: hash('sha256', $jsonContents),
            pdfPath: $pdfPath,
            pdfHash: hash('sha256', $file->contents),
            summary: $summary,
        );
    }

    private function summary(array $invoice): array
    {
        $required = [
            'number' => $invoice['number'] ?? null,
            'issue_date' => $invoice['issue_date'] ?? null,
            'currency_code' => $invoice['currency_code'] ?? null,
            'total_with_vat' => $invoice['totals']['total_with_vat'] ?? null,
            'seller_name' => $invoice['seller']['name'] ?? null,
        ];

        $missing = array_keys(array_filter($required, fn ($value) => $value === null || $value === ''));

        if ($missing !== []) {
            throw new RuntimeException('Incoming EN16931 invoice is missing: '.implode(', ', $missing).'.');
        }

        return $required + [
            'payment_due_date' => $invoice['payment_due_date'] ?? null,
            'type_code' => $invoice['type_code'] ?? null,
        ];
    }

    private function assertCleanPdf(string $contents): void
    {
        $contents = str_starts_with($contents, "\xEF\xBB\xBF") ? substr($contents, 3) : $contents;

        if (! str_starts_with($contents, '%PDF-')) {
            throw new RuntimeException('SUPER PDP Factur-X response is not a clean PDF document.');
        }
    }

    private function hasIntactArtifacts(SuperPdpInvoiceSync $sync): bool
    {
        if (! in_array($sync->status, ['incoming_staged', 'imported', 'import_blocked'], true)) {
            return false;
        }

        $artifacts = $sync->metadata['incoming']['artifacts'] ?? [];

        foreach (['en16931', 'factur_x'] as $name) {
            $path = $artifacts[$name]['path'] ?? null;
            $expectedHash = $artifacts[$name]['hash'] ?? null;

            if (! $path || ! $expectedHash || ! is_readable($path)) {
                return false;
            }

            $actualHash = hash_file('sha256', $path);

            if ($actualHash === false || ! hash_equals($expectedHash, $actualHash)) {
                return false;
            }
        }

        return true;
    }
}
