<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpClient;
use RuntimeException;
use Throwable;

class SuperPdpDownloadInvoiceCommand extends Command
{
    protected $signature = 'superpdp:download-invoice
        {invoice_id : SUPER PDP invoice id}
        {--format=factur-x : en16931, original, cii, ubl, or factur-x}
        {--output= : Optional output file path}
        {--allow-production : Allow running against a production SUPER PDP company}';

    protected $description = 'Download a SUPER PDP invoice representation for inspection or archival.';

    public function handle(SuperPdpClient $client, SuperPdpAccountGuard $guard): int
    {
        try {
            $guard->verifiedSession();
            $guard->company(allowProduction: (bool) $this->option('allow-production'));

            $invoiceId = (int) $this->argument('invoice_id');
            $format = (string) $this->option('format');

            if ($invoiceId <= 0) {
                throw new RuntimeException('invoice_id must be a positive integer.');
            }

            if ($format === 'en16931') {
                $contents = json_encode(
                    $client->getInvoice($invoiceId, 'en16931'),
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                );
                $extension = 'json';
            } else {
                $file = $client->getInvoiceFile($invoiceId, $format);
                $contents = $file->contents;
                $extension = $file->extension;
            }

            $path = $this->outputPath($invoiceId, $format, $extension);
            File::ensureDirectoryExists(dirname($path), 0750);
            File::put($path, $contents);

            $this->info('Downloaded invoice file');
            $this->line($path);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function outputPath(int $invoiceId, string $format, string $extension): string
    {
        if ($this->option('output')) {
            return (string) $this->option('output');
        }

        return storage_path('app/superpdp/downloads/invoice-'.$invoiceId.'-'.$format.'.'.$extension);
    }
}
