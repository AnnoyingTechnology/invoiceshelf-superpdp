<?php

namespace Modules\SuperPdp\Services;

use App\Models\Invoice;
use GuzzleHttp\Client;
use RuntimeException;

class InvoiceShelfInvoicePdfService
{
    private const MAX_PDF_BYTES = 50 * 1024 * 1024;

    public function __construct(private readonly ?Client $http = null) {}

    public function document(Invoice $invoice): array
    {
        $stored = $invoice->getGeneratedPDF('invoice');
        $storedPath = trim((string) data_get($stored, 'path', ''));

        if ($storedPath !== '') {
            $contents = $this->readStoredPdf($storedPath);
            $origin = 'persisted';
        } else {
            $renderer = $invoice->getPDFData();

            if (! is_object($renderer) || ! method_exists($renderer, 'output')) {
                throw new RuntimeException('InvoiceShelf did not return a PDF renderer for this invoice.');
            }

            $contents = $renderer->output();
            $origin = 'rendered';
        }

        if (! is_string($contents) || ! str_starts_with($contents, '%PDF-')) {
            throw new RuntimeException('InvoiceShelf did not produce a clean PDF invoice.');
        }

        if (strlen($contents) > self::MAX_PDF_BYTES) {
            throw new RuntimeException('InvoiceShelf PDF exceeds the 50 MiB Factur-X preparation limit.');
        }

        return [
            'contents' => $contents,
            'origin' => $origin,
            'hash' => hash('sha256', $contents),
        ];
    }

    private function readStoredPdf(string $path): string
    {
        if (is_file($path) && is_readable($path)) {
            $contents = file_get_contents($path);

            if ($contents !== false) {
                return $contents;
            }
        }

        if (filter_var($path, FILTER_VALIDATE_URL) && parse_url($path, PHP_URL_SCHEME) === 'https') {
            $response = ($this->http ?? new Client(['timeout' => 60, 'http_errors' => false]))
                ->get($path, ['allow_redirects' => false]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                return (string) $response->getBody();
            }
        }

        throw new RuntimeException('The persisted InvoiceShelf PDF is not readable.');
    }
}
