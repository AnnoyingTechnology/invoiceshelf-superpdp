<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use RuntimeException;
use Throwable;

class SuperPdpSandboxCycleCommand extends Command
{
    protected $signature = 'superpdp:sandbox-cycle
        {--format=factur-x : Generated invoice format: factur-x, cii, ubl, or ubl-peppol-bis}
        {--external-id= : Optional SUPER PDP external_id, max 36 chars}
        {--b2c : Generate a B2C sandbox invoice}
        {--no-submit : Generate and validate only; do not submit}';

    protected $description = 'Run a sandbox-only generated invoice validation/submission cycle.';

    public function handle(
        SuperPdpClient $client,
        SuperPdpAccountGuard $guard,
        SuperPdpSyncRepository $syncRepository,
    ): int {
        try {
            $guard->verifiedSession();
            $company = $guard->company(allowProduction: false);

            $this->info('SUPER PDP sandbox company');
            $this->line($this->encode([
                'env' => $company['env'] ?? null,
                'number_scheme' => $company['number_scheme'] ?? null,
                'number' => $company['number'] ?? null,
                'vat_regime' => $company['vat_regime'] ?? null,
                'has_vat_on_debits' => $company['has_vat_on_debits'] ?? null,
            ]));

            $format = (string) $this->option('format');
            $generated = $client->generateTestInvoice($format, (bool) $this->option('b2c'));
            $path = $this->writeSandboxArtifact($generated->contents, $generated->extension);

            $this->info('Generated sandbox invoice');
            $this->line($this->encode([
                'path' => $path,
                'content_type' => $generated->contentType,
                'bytes' => $generated->bytes(),
            ]));

            $validation = $client->validateInvoiceFile($path);
            $this->assertValidationPassed($validation);

            $this->info('Validation passed');

            if ((bool) $this->option('no-submit')) {
                return self::SUCCESS;
            }

            $externalId = $this->externalId();
            $processingRule = config('superpdp.default_processing_rule');
            $invoice = $client->createInvoiceFromFile($path, $generated->contentType, $externalId, $processingRule);

            $sync = $syncRepository->recordSubmittedInvoice(
                invoice: $invoice,
                externalId: $externalId,
                direction: 'out',
                processingRule: $processingRule,
                payloadHash: hash_file('sha256', $path) ?: null,
                metadata: [
                    'source' => 'sandbox-cycle',
                    'artifact_path' => $path,
                    'format' => $format,
                ],
            );

            if ($sync->superpdp_invoice_id) {
                $events = $client->listInvoiceEvents((int) $sync->superpdp_invoice_id);
                $syncRepository->recordEvents($sync, $events);
            }

            $this->info('Submitted sandbox invoice');
            $this->line($this->encode([
                'sync_id' => $sync->id,
                'superpdp_invoice_id' => $sync->superpdp_invoice_id,
                'external_id' => $sync->external_id,
                'status' => $sync->fresh()->status,
            ]));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function writeSandboxArtifact(string $contents, string $extension): string
    {
        $directory = (string) config('superpdp.sandbox_artifact_path');
        File::ensureDirectoryExists($directory, 0750);

        $path = $directory.'/generated-'.gmdate('Ymd-His').'-'.Str::lower(Str::random(8)).'.'.$extension;
        File::put($path, $contents);

        return $path;
    }

    private function externalId(): string
    {
        $externalId = (string) ($this->option('external-id') ?: 'is-sbx-'.gmdate('YmdHis').'-'.Str::lower(Str::random(8)));

        if (strlen($externalId) > 36) {
            throw new RuntimeException('external-id must be 36 characters or fewer.');
        }

        return $externalId;
    }

    private function assertValidationPassed(array $validation): void
    {
        $reports = $validation['data'] ?? null;

        if (! is_array($reports) || $reports === []) {
            throw new RuntimeException('SUPER PDP validation returned no report data.');
        }

        $invalid = collect($reports)->reject(fn (array $report) => ($report['is_valid'] ?? false) === true);

        if ($invalid->isNotEmpty()) {
            throw new RuntimeException('SUPER PDP validation failed: '.$this->encode($invalid->values()->all()));
        }
    }

    private function encode(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
