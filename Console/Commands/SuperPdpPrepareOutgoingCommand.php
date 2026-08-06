<?php

namespace Modules\SuperPdp\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Modules\SuperPdp\Data\SuperPdpFile;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpMappingException;
use Modules\SuperPdp\Services\InvoiceShelfInvoiceMapper;
use Modules\SuperPdp\Services\InvoiceShelfInvoicePdfService;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use RuntimeException;
use Throwable;

class SuperPdpPrepareOutgoingCommand extends Command
{
    protected $signature = 'superpdp:prepare-outgoing
        {--invoice-id=* : Restrict preparation to one or more InvoiceShelf invoice ids}
        {--limit=50 : Maximum invoices to inspect when invoice-id is not provided}
        {--include-synced : Include invoices that already have an outgoing SUPER PDP sync row}
        {--json-dir= : Write valid EN16931 JSON payloads to this directory; empty value uses storage/app/superpdp/outgoing-prepared}
        {--record : Persist local preparation/conversion state in SUPER PDP sync tables}
        {--convert= : Convert valid EN16931 JSON to cii, ubl, or factur-x through SUPER PDP}
        {--validate-converted : Validate the converted artifact through SUPER PDP; requires --convert and --allow-api}
        {--artifact-dir= : Write converted artifacts to this directory; empty value uses storage/app/superpdp/outgoing-prepared}
        {--allow-api : Allow SUPER PDP API calls for conversion/validation}
        {--allow-production : Allow API preparation against a production SUPER PDP company}
        {--output-json : Print a machine-readable JSON report}
        {--fail-on-invalid : Return a failure exit code when any selected invoice is invalid}';

    protected $description = 'Validate, prepare, and optionally convert outgoing InvoiceShelf invoices without submitting them.';

    public function handle(
        InvoiceShelfInvoiceMapper $mapper,
        SuperPdpClient $client,
        SuperPdpAccountGuard $guard,
        SuperPdpSyncRepository $syncRepository,
        InvoiceShelfInvoicePdfService $invoicePdfService,
    ): int {
        $report = [
            'valid' => [],
            'invalid' => [],
            'failed' => [],
        ];

        try {
            $convertTo = $this->convertFormat();
            $validateConverted = (bool) $this->option('validate-converted');
            $record = (bool) $this->option('record');

            if ($validateConverted && $convertTo === null) {
                throw new RuntimeException('--validate-converted requires --convert.');
            }

            if (($convertTo !== null || $validateConverted) && ! (bool) $this->option('allow-api')) {
                throw new RuntimeException('Conversion/validation calls SUPER PDP; pass --allow-api to run it intentionally.');
            }

            if ($convertTo !== null || $validateConverted) {
                $guard->verifiedSession();
                $guard->company(allowProduction: (bool) $this->option('allow-production'));
            }

            $jsonDir = $this->jsonDirectory();
            $artifactDir = $this->artifactDirectory($convertTo);

            foreach ($this->invoices() as $invoice) {
                $sync = null;

                try {
                    $payload = $mapper->mapToEn16931($invoice);
                    $encoded = $this->encode($payload);
                    $payloadHash = hash('sha256', $encoded);
                    $entry = [
                        'invoice_id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'external_id' => $this->externalId($invoice),
                        'payload_hash' => $payloadHash,
                    ];

                    if ($convertTo === 'factur-x' && $artifactDir !== null) {
                        $invoicePdf = $invoicePdfService->document($invoice);
                        $invoicePdfPath = $this->writeInvoiceShelfPdf(
                            $artifactDir,
                            $invoice,
                            $invoicePdf['contents'],
                            $payloadHash,
                        );
                        $entry['invoice_pdf'] = [
                            'path' => $invoicePdfPath,
                            'hash' => $invoicePdf['hash'],
                            'origin' => $invoicePdf['origin'],
                        ];
                    }

                    if ($jsonDir !== null) {
                        $path = $this->writePayload($jsonDir, $invoice, $encoded);
                        $entry['path'] = $path;
                    }

                    if ($record) {
                        $sync = $syncRepository->recordPreparedOutgoingInvoice(
                            invoice: $invoice,
                            externalId: $entry['external_id'],
                            processingRule: config('superpdp.default_processing_rule'),
                            payloadHash: $payloadHash,
                            metadata: [
                                'source' => 'prepare-outgoing',
                                'invoice_number' => $invoice->invoice_number,
                                'json_path' => $entry['path'] ?? null,
                                'invoice_pdf_path' => $entry['invoice_pdf']['path'] ?? null,
                                'invoice_pdf_hash' => $entry['invoice_pdf']['hash'] ?? null,
                                'invoice_pdf_origin' => $entry['invoice_pdf']['origin'] ?? null,
                            ],
                        );

                        $entry['sync_id'] = $sync->id;
                        $entry['status'] = $sync->status;
                    }

                    if ($convertTo !== null && $artifactDir !== null) {
                        $converted = $convertTo === 'factur-x'
                            ? $client->convertInvoiceJsonWithPdf($payload, $entry['invoice_pdf']['path'])
                            : $client->convertInvoiceJson($payload, $convertTo);
                        $convertedPath = $this->writeConvertedArtifact($artifactDir, $invoice, $convertTo, $converted, $payloadHash);
                        $convertedHash = hash('sha256', $converted->contents);
                        $validationReport = null;
                        $validationPassed = null;

                        $entry['converted'] = [
                            'format' => $convertTo,
                            'path' => $convertedPath,
                            'content_type' => $converted->contentType,
                            'bytes' => $converted->bytes(),
                            'artifact_hash' => $convertedHash,
                        ];

                        if ($validateConverted) {
                            $validationReport = $client->validateInvoiceFile($convertedPath);
                            $validationPassed = $this->validationPassed($validationReport);
                            $entry['validation'] = [
                                'passed' => $validationPassed,
                                'report' => $validationReport,
                            ];
                        }

                        if ($record && $sync) {
                            $sync = $syncRepository->recordOutgoingConversion(
                                sync: $sync,
                                format: $convertTo,
                                artifactPath: $convertedPath,
                                artifactHash: $convertedHash,
                                validationReport: $validationReport,
                                validationPassed: $validationPassed,
                            );

                            $entry['status'] = $sync->status;
                        }
                    }

                    $report['valid'][] = $entry;
                } catch (SuperPdpMappingException $e) {
                    $report['invalid'][] = [
                        'invoice_id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'issues' => $e->issues(),
                    ];
                } catch (Throwable $e) {
                    if ($sync) {
                        $syncRepository->recordOutgoingFailure(
                            sync: $sync,
                            status: 'conversion_failed',
                            message: $e->getMessage(),
                            metadata: [
                                'source' => 'prepare-outgoing',
                                'invoice_id' => $invoice->id,
                                'invoice_number' => $invoice->invoice_number,
                            ],
                        );
                    }

                    $report['failed'][] = [
                        'invoice_id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'message' => $e->getMessage(),
                    ];
                }
            }

            $this->renderReport($report);

            if (
                $report['failed'] !== []
                || $this->hasValidationFailures($report)
                || ((bool) $this->option('fail-on-invalid') && $report['invalid'] !== [])
            ) {
                return self::FAILURE;
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function invoices()
    {
        $ids = collect($this->option('invoice-id'))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values();

        $query = Invoice::query()
            ->with([
                'company.address',
                'currency',
                'customer.billingAddress',
                'customer.shippingAddress',
                'items.taxes',
                'taxes',
            ])
            ->orderBy('id');

        if ($ids->isNotEmpty()) {
            $query->whereIn('id', $ids);
        } else {
            $query
                ->whereIn('status', [
                    Invoice::STATUS_SENT,
                    Invoice::STATUS_VIEWED,
                    Invoice::STATUS_COMPLETED,
                ])
                ->limit($this->limit());
        }

        if (! (bool) $this->option('include-synced')) {
            $query->whereNotIn('id', SuperPdpInvoiceSync::query()
                ->where('direction', 'out')
                ->whereNotNull('invoice_id')
                ->select('invoice_id'));
        }

        return $query->get();
    }

    private function limit(): int
    {
        return min(max((int) $this->option('limit'), 1), 1000);
    }

    private function jsonDirectory(): ?string
    {
        if ($this->option('json-dir') === null) {
            return null;
        }

        $dir = (string) $this->option('json-dir');

        return $dir !== '' ? $dir : storage_path('app/superpdp/outgoing-prepared');
    }

    private function artifactDirectory(?string $convertTo): ?string
    {
        if ($convertTo === null) {
            return null;
        }

        $dir = (string) ($this->option('artifact-dir') ?? '');

        return $dir !== '' ? $dir : storage_path('app/superpdp/outgoing-prepared');
    }

    private function writePayload(string $jsonDir, Invoice $invoice, string $encoded): string
    {
        File::ensureDirectoryExists($jsonDir, 0750, true);

        $filename = sprintf(
            'invoice-%d-%s.json',
            $invoice->id,
            $this->fileSafeInvoiceNumber($invoice),
        );
        $path = rtrim($jsonDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$filename;

        if (File::put($path, $encoded.PHP_EOL) === false) {
            throw new RuntimeException('Could not write prepared EN16931 JSON payload: '.$path);
        }

        return $path;
    }

    private function writeConvertedArtifact(
        string $artifactDir,
        Invoice $invoice,
        string $format,
        SuperPdpFile $file,
        string $payloadHash,
    ): string {
        File::ensureDirectoryExists($artifactDir, 0750, true);

        $filename = sprintf(
            'invoice-%d-%s-%s-%s.%s',
            $invoice->id,
            $this->fileSafeInvoiceNumber($invoice),
            $format,
            substr($payloadHash, 0, 12),
            $file->extension,
        );
        $path = rtrim($artifactDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$filename;

        if (File::put($path, $file->contents) === false) {
            throw new RuntimeException('Could not write converted SUPER PDP artifact: '.$path);
        }

        return $path;
    }

    private function writeInvoiceShelfPdf(
        string $artifactDir,
        Invoice $invoice,
        string $contents,
        string $payloadHash,
    ): string {
        File::ensureDirectoryExists($artifactDir, 0750, true);

        $path = rtrim($artifactDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.sprintf(
            'invoice-%d-%s-invoiceshelf-%s.pdf',
            $invoice->id,
            $this->fileSafeInvoiceNumber($invoice),
            substr($payloadHash, 0, 12),
        );

        if (File::put($path, $contents) === false) {
            throw new RuntimeException('Could not write InvoiceShelf PDF artifact: '.$path);
        }

        @chmod($path, 0640);

        return $path;
    }

    private function renderReport(array $report): void
    {
        if ((bool) $this->option('output-json')) {
            $this->line($this->encode($report));

            return;
        }

        $this->info('Valid outgoing invoices: '.count($report['valid']));
        $this->info('Invalid outgoing invoices: '.count($report['invalid']));
        $this->info('Failed outgoing invoices: '.count($report['failed']));

        foreach ($report['valid'] as $entry) {
            $line = sprintf(
                '  [%d] %s external_id=%s hash=%s',
                $entry['invoice_id'],
                $entry['invoice_number'],
                $entry['external_id'],
                $entry['payload_hash'],
            );

            if (isset($entry['path'])) {
                $line .= ' path='.$entry['path'];
            }

            if (isset($entry['converted'])) {
                $line .= sprintf(
                    ' converted=%s artifact=%s',
                    $entry['converted']['format'],
                    $entry['converted']['path'],
                );
            }

            if (isset($entry['status'])) {
                $line .= ' status='.$entry['status'];
            }

            $this->line($line);

            if (($entry['validation']['passed'] ?? true) === false) {
                $this->warn('    SUPER PDP validation failed for converted artifact.');
            }
        }

        foreach ($report['invalid'] as $entry) {
            $this->warn(sprintf('  [%d] %s', $entry['invoice_id'], $entry['invoice_number'] ?: '<unnumbered>'));

            foreach ($entry['issues'] as $issue) {
                $this->line(sprintf('    - %s: %s', $issue['path'], $issue['message']));
            }
        }

        foreach ($report['failed'] as $entry) {
            $this->error(sprintf(
                '  [%d] %s: %s',
                $entry['invoice_id'],
                $entry['invoice_number'] ?: '<unnumbered>',
                $entry['message'],
            ));
        }
    }

    private function encode(array $payload): string
    {
        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function convertFormat(): ?string
    {
        $format = $this->option('convert');

        if ($format === null || $format === '') {
            return null;
        }

        $format = (string) $format;

        if (! in_array($format, ['cii', 'ubl', 'factur-x'], true)) {
            throw new RuntimeException('--convert must be one of: cii, ubl, factur-x.');
        }

        return $format;
    }

    private function externalId(Invoice $invoice): string
    {
        $invoiceId = (int) $invoice->getKey();
        $companyId = (int) $invoice->company_id;

        if ($invoiceId <= 0 || $companyId <= 0) {
            throw new RuntimeException('Cannot build a stable SUPER PDP external_id without saved invoice and company ids.');
        }

        return 'is-'.$companyId.'-'.$invoiceId;
    }

    private function validationPassed(array $validationReport): bool
    {
        $reports = $validationReport['data'] ?? null;

        if (! is_array($reports) || $reports === []) {
            return false;
        }

        return collect($reports)->every(fn (array $report) => ($report['is_valid'] ?? false) === true);
    }

    private function hasValidationFailures(array $report): bool
    {
        return collect($report['valid'])
            ->contains(fn (array $entry) => ($entry['validation']['passed'] ?? true) === false);
    }

    private function fileSafeInvoiceNumber(Invoice $invoice): string
    {
        return preg_replace('/[^A-Za-z0-9_.-]+/', '-', (string) $invoice->invoice_number) ?: 'unnumbered';
    }
}
