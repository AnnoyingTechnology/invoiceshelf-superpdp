<?php

namespace Modules\SuperPdp\Services;

use App\Models\Invoice;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use RuntimeException;

class SuperPdpOutgoingPreparationService
{
    public function __construct(
        private readonly InvoiceShelfInvoiceMapper $mapper,
        private readonly SuperPdpClient $client,
        private readonly SuperPdpSyncRepository $syncRepository,
        private readonly SuperPdpArtifactStore $artifactStore,
        private readonly SuperPdpValidationService $validationService,
        private readonly SuperPdpRecipientDirectoryService $recipientDirectory,
        private readonly InvoiceShelfInvoicePdfService $invoicePdfService,
    ) {}

    public function prepare(
        Invoice $invoice,
        string $format,
        string $source = 'automation',
        ?string $businessProcessType = null,
        ?string $buyerElectronicAddress = null,
    ): SuperPdpInvoiceSync {
        $this->assertConfiguredCompany($invoice);

        if (! in_array($format, ['cii', 'ubl', 'factur-x'], true)) {
            throw new RuntimeException('Unsupported automated outgoing format: '.$format);
        }

        $payload = $this->mapper->mapToEn16931($invoice, $businessProcessType);
        $payload['buyer']['electronic_address'] = $this->recipientDirectory->resolve(
            $payload['buyer']['legal_registration_identifier']['value'],
            $buyerElectronicAddress,
        );
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $payloadHash = hash('sha256', $encoded);
        $jsonContents = $encoded.PHP_EOL;
        $directory = (string) config('superpdp.outgoing_artifact_path');
        $number = $this->artifactStore->safeSegment((string) $invoice->invoice_number, 'unnumbered');
        $jsonPath = $this->artifactStore->write(
            $directory,
            sprintf('invoice-%d-%s-%s.json', $invoice->id, $number, substr($payloadHash, 0, 12)),
            $jsonContents,
        );

        $preparedMetadata = [
            'source' => $source,
            'invoice_number' => $invoice->invoice_number,
            'business_process_type' => $payload['process_control']['business_process_type'],
            'buyer_electronic_address' => $payload['buyer']['electronic_address']['scheme'].':'.$payload['buyer']['electronic_address']['value'],
            'json_path' => $jsonPath,
            'json_artifact_hash' => hash('sha256', $jsonContents),
        ];

        $invoicePdfPath = null;

        if ($format === 'factur-x') {
            $invoicePdf = $this->invoicePdfService->document($invoice);
            $invoicePdfPath = $this->artifactStore->write(
                $directory,
                sprintf('invoice-%d-%s-invoiceshelf-%s.pdf', $invoice->id, $number, substr($payloadHash, 0, 12)),
                $invoicePdf['contents'],
            );
            $preparedMetadata += [
                'invoice_pdf_path' => $invoicePdfPath,
                'invoice_pdf_hash' => $invoicePdf['hash'],
                'invoice_pdf_origin' => $invoicePdf['origin'],
            ];
        }

        $sync = $this->syncRepository->recordPreparedOutgoingInvoice(
            invoice: $invoice,
            externalId: $this->externalId($invoice),
            processingRule: config('superpdp.default_processing_rule'),
            payloadHash: $payloadHash,
            metadata: $preparedMetadata,
        );

        $converted = $format === 'factur-x'
            ? $this->client->convertInvoiceJsonWithPdf($payload, (string) $invoicePdfPath)
            : $this->client->convertInvoiceJson($payload, $format);
        $artifactHash = hash('sha256', $converted->contents);
        $artifactPath = $this->artifactStore->write(
            $directory,
            sprintf(
                'invoice-%d-%s-%s-%s.%s',
                $invoice->id,
                $number,
                $format,
                substr($payloadHash, 0, 12),
                $converted->extension,
            ),
            $converted->contents,
        );
        $validation = $this->client->validateInvoiceFile($artifactPath);

        return $this->syncRepository->recordOutgoingConversion(
            sync: $sync,
            format: $format,
            artifactPath: $artifactPath,
            artifactHash: $artifactHash,
            validationReport: $validation,
            validationPassed: $this->validationService->passed($validation),
        );
    }

    public function recipientDirectoryStatus(
        Invoice $invoice,
        ?string $businessProcessType = null,
        ?string $buyerElectronicAddress = null,
    ): array {
        $payload = $this->mapper->mapToEn16931($invoice, $businessProcessType);

        return $this->recipientDirectory->check(
            $payload['buyer']['legal_registration_identifier']['value'],
            $buyerElectronicAddress,
        );
    }

    public function externalId(Invoice $invoice): string
    {
        $invoiceId = (int) $invoice->getKey();
        $companyId = (int) $invoice->company_id;

        if ($invoiceId <= 0 || $companyId <= 0) {
            throw new RuntimeException('Cannot build a stable SUPER PDP external_id without saved invoice and company ids.');
        }

        return 'is-'.$companyId.'-'.$invoiceId;
    }

    private function assertConfiguredCompany(Invoice $invoice): void
    {
        $configuredCompanyId = (int) config('superpdp.invoiceshelf_company_id');

        if ($configuredCompanyId <= 0) {
            throw new RuntimeException('Set SUPERPDP_INVOICESHELF_COMPANY_ID before preparing invoices through SUPER PDP.');
        }

        if ((int) $invoice->company_id !== $configuredCompanyId) {
            throw new RuntimeException('Invoice '.$invoice->id.' does not belong to the configured SUPER PDP InvoiceShelf company.');
        }
    }
}
