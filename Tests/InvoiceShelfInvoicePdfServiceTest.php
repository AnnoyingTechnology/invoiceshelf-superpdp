<?php

use App\Models\Invoice;
use Modules\SuperPdp\Services\InvoiceShelfInvoicePdfService;

class InvoiceShelfPdfTestRenderer
{
    public function __construct(private readonly string $contents) {}

    public function output(): string
    {
        return $this->contents;
    }
}

class InvoiceShelfPdfTestInvoice extends Invoice
{
    public mixed $storedPdf = false;

    public string $renderedPdf = '%PDF-1.7 rendered InvoiceShelf branding';

    public function getGeneratedPDF($collectionName)
    {
        return $this->storedPdf;
    }

    public function getPDFData()
    {
        return new InvoiceShelfPdfTestRenderer($this->renderedPdf);
    }
}

return [
    'uses the persisted InvoiceShelf invoice PDF when one exists' => function (): void {
        $path = tempnam(sys_get_temp_dir(), 'invoiceshelf-pdf-');

        if ($path === false) {
            throw new RuntimeException('Could not create the InvoiceShelf PDF fixture.');
        }

        $contents = '%PDF-1.7 persisted InvoiceShelf branding';
        file_put_contents($path, $contents);

        try {
            $invoice = new InvoiceShelfPdfTestInvoice;
            $invoice->storedPdf = collect(['path' => $path]);
            $invoice->renderedPdf = '%PDF-1.7 replacement that must not be used';
            $document = (new InvoiceShelfInvoicePdfService)->document($invoice);

            assertSameValue($contents, $document['contents'], 'A persisted invoice PDF must take precedence over re-rendering.');
            assertSameValue('persisted', $document['origin'], 'Evidence should disclose that the persisted InvoiceShelf PDF was used.');
            assertSameValue(hash('sha256', $contents), $document['hash'], 'The exact source PDF should be hashed.');
        } finally {
            @unlink($path);
        }
    },

    'renders the normal InvoiceShelf PDF when no persisted copy exists' => function (): void {
        $invoice = new InvoiceShelfPdfTestInvoice;
        $document = (new InvoiceShelfInvoicePdfService)->document($invoice);

        assertSameValue($invoice->renderedPdf, $document['contents'], 'Factur-X should use InvoiceShelf visual output, not a provider template.');
        assertSameValue('rendered', $document['origin'], 'Evidence should disclose a freshly rendered InvoiceShelf PDF.');
    },

    'rejects a non-PDF InvoiceShelf rendering' => function (): void {
        $invoice = new InvoiceShelfPdfTestInvoice;
        $invoice->renderedPdf = '<html>not a PDF</html>';

        try {
            (new InvoiceShelfInvoicePdfService)->document($invoice);
        } catch (RuntimeException $e) {
            assertTrue(str_contains($e->getMessage(), 'clean PDF'), 'Invalid InvoiceShelf output should fail before provider conversion.');

            return;
        }

        throw new RuntimeException('Expected a non-PDF InvoiceShelf rendering to be rejected.');
    },
];
