<?php

use App\Models\Invoice;
use GuzzleHttp\Client as PreparationGuzzleClient;
use GuzzleHttp\Handler\MockHandler as PreparationMockHandler;
use GuzzleHttp\HandlerStack as PreparationHandlerStack;
use GuzzleHttp\Middleware as PreparationMiddleware;
use GuzzleHttp\Psr7\Response as PreparationResponse;
use Illuminate\Support\Facades\File;
use Modules\SuperPdp\Services\InvoiceShelfInvoiceMapper;
use Modules\SuperPdp\Services\InvoiceShelfInvoicePdfService;
use Modules\SuperPdp\Services\SuperPdpArtifactStore;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpOutgoingPreparationService;
use Modules\SuperPdp\Services\SuperPdpRecipientDirectoryService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Modules\SuperPdp\Services\SuperPdpValidationService;
use Psr\Http\Message\RequestInterface as PreparationRequestInterface;

class BrandedPreparationPdfService extends InvoiceShelfInvoicePdfService
{
    public const CONTENTS = "%PDF-1.7\nINVOICESHELF-BRANDING-MARKER";

    public function document(Invoice $invoice): array
    {
        return [
            'contents' => self::CONTENTS,
            'origin' => 'rendered',
            'hash' => hash('sha256', self::CONTENTS),
        ];
    }
}

return [
    'automated preparation writes and validates a stable outgoing artifact' => function (): void {
        withRolledBackDatabase(function (): void {
            $directory = sys_get_temp_dir().'/superpdp-preparation-'.bin2hex(random_bytes(6));
            $previousDirectory = config('superpdp.outgoing_artifact_path');
            $previousCompanyId = config('superpdp.invoiceshelf_company_id');
            config([
                'superpdp.outgoing_artifact_path' => $directory,
                'superpdp.invoiceshelf_company_id' => 77,
            ]);

            try {
                $mock = new PreparationMockHandler([
                    new PreparationResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'data' => [[
                            'identifier' => '0225:987654321_ACCOUNTING',
                            'is_active' => true,
                        ]],
                    ], JSON_THROW_ON_ERROR)),
                    new PreparationResponse(200, ['Content-Type' => 'application/xml'], '<?xml version="1.0"?><Invoice/>'),
                    new PreparationResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'data' => [['is_valid' => true]],
                    ], JSON_THROW_ON_ERROR)),
                ]);
                $http = new PreparationGuzzleClient([
                    'base_uri' => 'https://api.superpdp.test',
                    'handler' => PreparationHandlerStack::create($mock),
                    'http_errors' => false,
                ]);
                $client = new SuperPdpClient([
                    'base_url' => 'https://api.superpdp.test',
                    'access_token' => 'test-token',
                ], $http);
                $invoice = mapperFixture(['id' => 920001]);
                $invoice->company_id = 77;
                $service = new SuperPdpOutgoingPreparationService(
                    new InvoiceShelfInvoiceMapper,
                    $client,
                    new SuperPdpSyncRepository,
                    new SuperPdpArtifactStore,
                    new SuperPdpValidationService,
                    new SuperPdpRecipientDirectoryService($client),
                    new InvoiceShelfInvoicePdfService,
                );

                $sync = $service->prepare($invoice, 'cii');
                $prepared = json_decode(file_get_contents($sync->metadata['prepared']['json_path']), true, flags: JSON_THROW_ON_ERROR);

                assertSameValue('is-77-920001', $sync->external_id, 'Automated external id should be stable per company and invoice.');
                assertSameValue('S1', $prepared['process_control']['business_process_type'], 'Prepared artifact should include the configured billing framework.');
                assertSameValue('EUR', $prepared['totals']['total_vat_amount']['currency_code'], 'Prepared VAT amount should retain its currency.');
                assertSameValue('987654321_ACCOUNTING', $prepared['buyer']['electronic_address']['value'], 'Preparation should use the active directory recipient address.');
                assertSameValue('ready_to_submit', $sync->status, 'A valid converted artifact should be ready to submit.');
                assertTrue(is_readable($sync->metadata['prepared']['json_path']), 'Prepared EN16931 JSON should be durable.');
                assertTrue(is_readable($sync->metadata['converted']['artifact_path']), 'Converted artifact should be durable.');
                assertSameValue(
                    hash_file('sha256', $sync->metadata['converted']['artifact_path']),
                    $sync->metadata['converted']['artifact_hash'],
                    'Recorded converted hash should match the artifact.',
                );
            } finally {
                config([
                    'superpdp.outgoing_artifact_path' => $previousDirectory,
                    'superpdp.invoiceshelf_company_id' => $previousCompanyId,
                ]);
                File::deleteDirectory($directory);
            }
        });
    },

    'Factur-X preparation preserves and records the InvoiceShelf visual PDF' => function (): void {
        withRolledBackDatabase(function (): void {
            $directory = sys_get_temp_dir().'/superpdp-facturx-preparation-'.bin2hex(random_bytes(6));
            $previousDirectory = config('superpdp.outgoing_artifact_path');
            $previousCompanyId = config('superpdp.invoiceshelf_company_id');
            config([
                'superpdp.outgoing_artifact_path' => $directory,
                'superpdp.invoiceshelf_company_id' => 77,
            ]);

            try {
                $mock = new PreparationMockHandler([
                    new PreparationResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'data' => [[
                            'identifier' => '0225:987654321_ACCOUNTING',
                            'is_active' => true,
                        ]],
                    ], JSON_THROW_ON_ERROR)),
                    new PreparationResponse(200, ['Content-Type' => 'application/pdf'], "%PDF-1.7\nFACTUR-X-HYBRID"),
                    new PreparationResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'data' => [['is_valid' => true]],
                    ], JSON_THROW_ON_ERROR)),
                ]);
                $history = [];
                $multipartBody = null;
                $stack = PreparationHandlerStack::create($mock);
                $stack->push(PreparationMiddleware::history($history));
                $stack->push(PreparationMiddleware::tap(function (PreparationRequestInterface $request) use (&$multipartBody): void {
                    if ($request->getUri()->getPath() === '/v1.beta/invoices/convert') {
                        $multipartBody = (string) $request->getBody();
                    }
                }));
                $http = new PreparationGuzzleClient([
                    'base_uri' => 'https://api.superpdp.test',
                    'handler' => $stack,
                    'http_errors' => false,
                ]);
                $client = new SuperPdpClient([
                    'base_url' => 'https://api.superpdp.test',
                    'access_token' => 'test-token',
                ], $http);
                $invoice = mapperFixture(['id' => 920002]);
                $invoice->company_id = 77;
                $service = new SuperPdpOutgoingPreparationService(
                    new InvoiceShelfInvoiceMapper,
                    $client,
                    new SuperPdpSyncRepository,
                    new SuperPdpArtifactStore,
                    new SuperPdpValidationService,
                    new SuperPdpRecipientDirectoryService($client),
                    new BrandedPreparationPdfService,
                );

                $sync = $service->prepare($invoice, 'factur-x');
                $metadata = $sync->metadata;

                assertSameValue('ready_to_submit', $sync->status, 'Validated branded Factur-X should be ready to submit.');
                assertSameValue('factur-x', $metadata['converted']['format'], 'The converted artifact should remain Factur-X.');
                assertSameValue('rendered', $metadata['prepared']['invoice_pdf_origin'], 'Evidence should identify the InvoiceShelf PDF origin.');
                assertSameValue(
                    BrandedPreparationPdfService::CONTENTS,
                    file_get_contents($metadata['prepared']['invoice_pdf_path']),
                    'The exact InvoiceShelf visual PDF should be stored for review.',
                );
                assertSameValue(
                    hash('sha256', BrandedPreparationPdfService::CONTENTS),
                    $metadata['prepared']['invoice_pdf_hash'],
                    'Evidence should hash the exact visual PDF.',
                );
                assertTrue(is_string($multipartBody) && str_contains($multipartBody, 'INVOICESHELF-BRANDING-MARKER'), 'The converter request must contain the InvoiceShelf-branded PDF.');
                assertTrue(str_contains((string) $multipartBody, 'name="invoice"'), 'The converter request must also contain structured invoice data.');
            } finally {
                config([
                    'superpdp.outgoing_artifact_path' => $previousDirectory,
                    'superpdp.invoiceshelf_company_id' => $previousCompanyId,
                ]);
                File::deleteDirectory($directory);
            }
        });
    },
];
