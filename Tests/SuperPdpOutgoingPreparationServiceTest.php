<?php

use GuzzleHttp\Client as PreparationGuzzleClient;
use GuzzleHttp\Handler\MockHandler as PreparationMockHandler;
use GuzzleHttp\HandlerStack as PreparationHandlerStack;
use GuzzleHttp\Psr7\Response as PreparationResponse;
use Illuminate\Support\Facades\File;
use Modules\SuperPdp\Services\InvoiceShelfInvoiceMapper;
use Modules\SuperPdp\Services\SuperPdpArtifactStore;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpOutgoingPreparationService;
use Modules\SuperPdp\Services\SuperPdpRecipientDirectoryService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Modules\SuperPdp\Services\SuperPdpValidationService;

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
];
