<?php

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Currency;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use GuzzleHttp\Client as IncomingGuzzleClient;
use GuzzleHttp\Handler\MockHandler as IncomingMockHandler;
use GuzzleHttp\HandlerStack as IncomingHandlerStack;
use GuzzleHttp\Middleware as IncomingMiddleware;
use GuzzleHttp\Psr7\Response as IncomingResponse;
use Illuminate\Support\Facades\File;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpImportBlockedException;
use Modules\SuperPdp\Services\SuperPdpArtifactStore;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpIncomingExpenseImporter;
use Modules\SuperPdp\Services\SuperPdpIncomingInvoiceService;
use Modules\SuperPdp\Services\SuperPdpIncomingPollService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;

function incomingClient(array $responses, array &$history = []): SuperPdpClient
{
    $mock = new IncomingMockHandler($responses);
    $stack = IncomingHandlerStack::create($mock);
    $history = [];
    $stack->push(IncomingMiddleware::history($history));
    $http = new IncomingGuzzleClient([
        'base_uri' => 'https://api.superpdp.test',
        'handler' => $stack,
        'http_errors' => false,
    ]);

    return new SuperPdpClient([
        'base_url' => 'https://api.superpdp.test',
        'access_token' => 'test-token',
    ], $http);
}

function incomingEnvelope(int $id = 930001): array
{
    return [
        'id' => $id,
        'direction' => 'in',
        'external_id' => 'supplier-reference-'.$id,
        'events' => [['status_code' => 'fr:received']],
        'en_invoice' => [
            'number' => 'SUP-'.$id,
            'issue_date' => '2026-08-01',
            'payment_due_date' => '2026-08-31',
            'currency_code' => 'EUR',
            'type_code' => 380,
            'seller' => ['name' => 'Supplier SAS'],
            'totals' => ['total_with_vat' => '123.45'],
            'lines' => [],
        ],
    ];
}

return [
    'polling requests incoming invoices and advances the cursor across pages' => function (): void {
        withRolledBackDatabase(function (): void {
            $history = [];
            $client = incomingClient([
                new IncomingResponse(200, ['Content-Type' => 'application/json'], json_encode([
                    'data' => [['id' => 930000, 'direction' => 'out']],
                    'has_after' => true,
                ], JSON_THROW_ON_ERROR)),
                new IncomingResponse(200, ['Content-Type' => 'application/json'], json_encode([
                    'data' => [incomingEnvelope()],
                    'has_after' => false,
                ], JSON_THROW_ON_ERROR)),
            ], $history);
            $repository = new SuperPdpSyncRepository;
            $service = new SuperPdpIncomingPollService($client, $repository);

            $result = $service->poll(10, null, true);
            $sync = SuperPdpInvoiceSync::query()->find($result['sync_ids'][0]);

            assertSameValue(1, count($result['invoices']), 'Only incoming invoices should be returned.');
            assertSameValue(930001, $repository->nextIncomingStartingAfterId(), 'Cursor should advance across outgoing-only pages.');
            assertSameValue('received', $sync->status, 'New incoming invoice should have local received status.');
            assertSameValue('fr:received', $sync->remote_status, 'Incoming remote status should be retained separately.');
            assertSameValue('spdp-in-930001', $sync->external_id, 'Incoming external id should be locally collision-safe.');
            assertSameValue(2, count($history), 'Polling should request both pages.');

            foreach ($history as $transaction) {
                parse_str($transaction['request']->getUri()->getQuery(), $query);
                assertSameValue('in', $query['direction'] ?? null, 'Every incoming page should use SUPER PDP direction filtering.');
            }
        });
    },

    'incoming staging stores EN16931 and clean Factur-X artifacts idempotently' => function (): void {
        withRolledBackDatabase(function (): void {
            $directory = sys_get_temp_dir().'/superpdp-incoming-'.bin2hex(random_bytes(6));
            $previousDirectory = config('superpdp.incoming_artifact_path');
            config(['superpdp.incoming_artifact_path' => $directory]);

            try {
                $history = [];
                $envelope = incomingEnvelope(930002);
                $client = incomingClient([
                    new IncomingResponse(200, ['Content-Type' => 'application/json'], json_encode($envelope, JSON_THROW_ON_ERROR)),
                    new IncomingResponse(200, ['Content-Type' => 'application/pdf'], "%PDF-1.7\nfixture"),
                ], $history);
                $repository = new SuperPdpSyncRepository;
                $sync = $repository->recordIncomingInvoice($envelope);
                $service = new SuperPdpIncomingInvoiceService($client, $repository, new SuperPdpArtifactStore);

                $staged = $service->stage($sync);
                $stagedAgain = $service->stage($staged);

                assertSameValue('incoming_staged', $staged->status, 'Incoming artifacts should transition to staged.');
                assertSameValue('SUP-930002', $staged->metadata['incoming']['summary']['number'], 'Staged summary should retain invoice number.');
                assertTrue(is_readable($staged->metadata['incoming']['artifacts']['en16931']['path']), 'EN16931 artifact should be readable.');
                assertTrue(is_readable($staged->metadata['incoming']['artifacts']['factur_x']['path']), 'Factur-X artifact should be readable.');
                assertSameValue($staged->id, $stagedAgain->id, 'Restaging intact artifacts should be idempotent.');
                assertSameValue(2, count($history), 'Idempotent restaging should not call SUPER PDP again.');
            } finally {
                config(['superpdp.incoming_artifact_path' => $previousDirectory]);
                File::deleteDirectory($directory);
            }
        });
    },

    'incoming staging rejects PDFs wrapped in HTTP headers' => function (): void {
        withRolledBackDatabase(function (): void {
            $directory = sys_get_temp_dir().'/superpdp-incoming-bad-pdf-'.bin2hex(random_bytes(6));
            $previousDirectory = config('superpdp.incoming_artifact_path');
            config(['superpdp.incoming_artifact_path' => $directory]);

            try {
                $envelope = incomingEnvelope(930003);
                $history = [];
                $client = incomingClient([
                    new IncomingResponse(200, ['Content-Type' => 'application/json'], json_encode($envelope, JSON_THROW_ON_ERROR)),
                    new IncomingResponse(200, ['Content-Type' => 'application/pdf'], "HTTP/1.0 200 OK\r\n\r\n%PDF-1.7\nfixture"),
                ], $history);
                $repository = new SuperPdpSyncRepository;
                $sync = $repository->recordIncomingInvoice($envelope);
                $service = new SuperPdpIncomingInvoiceService($client, $repository, new SuperPdpArtifactStore);

                try {
                    $service->stage($sync);
                } catch (RuntimeException $e) {
                    assertTrue(str_contains($e->getMessage(), 'clean PDF'), 'Wrapped PDF should fail with a clear integrity error.');

                    return;
                }

                throw new RuntimeException('Expected wrapped PDF to be rejected.');
            } finally {
                config(['superpdp.incoming_artifact_path' => $previousDirectory]);
                File::deleteDirectory($directory);
            }
        });
    },

    'event polling preserves local workflow status while updating remote status' => function (): void {
        withRolledBackDatabase(function (): void {
            $repository = new SuperPdpSyncRepository;
            $sync = $repository->recordIncomingInvoice(incomingEnvelope(930004));
            $sync->forceFill(['status' => 'incoming_staged'])->save();

            $repository->recordEvents($sync->fresh(), [
                'data' => [[
                    'id' => 940001,
                    'status_code' => 'fr:accepted',
                    'created_at' => '2026-08-05T12:00:00Z',
                ]],
            ]);
            $sync = $sync->fresh();

            assertSameValue('incoming_staged', $sync->status, 'Remote events must not erase local staging state.');
            assertSameValue('fr:accepted', $sync->remote_status, 'Latest remote event should update remote status.');
        });
    },

    'explicit incoming import creates one expense with selected ownership and preserves the staged receipt' => function (): void {
        withRolledBackDatabase(function (): void {
            $mediaRoot = sys_get_temp_dir().'/superpdp-media-'.bin2hex(random_bytes(6));
            $pdfPath = sys_get_temp_dir().'/superpdp-import-'.bin2hex(random_bytes(6)).'.pdf';
            File::put($pdfPath, "%PDF-1.7\nfixture");
            $previousConfig = [
                'company' => config('superpdp.incoming_company_id'),
                'category' => config('superpdp.incoming_expense_category_id'),
                'creator' => config('superpdp.incoming_creator_id'),
                'disk' => config('media-library.disk_name'),
                'test_disk' => config('filesystems.disks.superpdp_test_media'),
            ];

            try {
                $company = Company::query()->create(['name' => 'Import Company']);
                $currency = Currency::query()->create([
                    'name' => 'Euro',
                    'code' => 'EUR',
                    'symbol' => '€',
                    'precision' => 2,
                    'thousand_separator' => ' ',
                    'decimal_separator' => ',',
                    'swap_currency_symbol' => false,
                ]);
                $creator = User::query()->create(['name' => 'Import Operator', 'role' => 'admin']);
                $creator->companies()->attach($company->id);
                $category = ExpenseCategory::query()->create(['name' => 'Supplier invoices', 'company_id' => $company->id]);
                CompanySetting::query()->create(['company_id' => $company->id, 'option' => 'currency', 'value' => (string) $currency->id]);
                config([
                    'superpdp.incoming_company_id' => null,
                    'superpdp.incoming_expense_category_id' => null,
                    'superpdp.incoming_creator_id' => null,
                    'filesystems.disks.superpdp_test_media' => ['driver' => 'local', 'root' => $mediaRoot],
                    'media-library.disk_name' => 'superpdp_test_media',
                    'media-library.queue_conversions_by_default' => false,
                ]);

                $sync = SuperPdpInvoiceSync::query()->create([
                    'company_id' => $company->id,
                    'direction' => 'in',
                    'superpdp_invoice_id' => 930005,
                    'external_id' => 'spdp-in-930005',
                    'status' => 'incoming_staged',
                    'metadata' => [
                        'incoming' => [
                            'summary' => incomingEnvelope(930005)['en_invoice'] + [
                                'seller_name' => 'Supplier SAS',
                                'total_with_vat' => '123.45',
                            ],
                            'artifacts' => ['factur_x' => ['path' => $pdfPath, 'hash' => hash_file('sha256', $pdfPath)]],
                        ],
                    ],
                ]);
                $importer = new SuperPdpIncomingExpenseImporter(new SuperPdpSyncRepository);

                $imported = $importer->import($sync, $company->id, $category->id, $creator->id);
                $importedAgain = $importer->import($imported, $company->id, $category->id, $creator->id);
                $expense = Expense::query()->findOrFail($imported->expense_id);

                assertSameValue('imported', $imported->status, 'Successful import should set local imported status.');
                assertSameValue(12345, (int) $expense->amount, 'Expense amount should use currency minor units.');
                assertSameValue(1, Expense::query()->where('company_id', $company->id)->count(), 'Repeated import must not duplicate the expense.');
                assertSameValue($imported->expense_id, $importedAgain->expense_id, 'Repeated import should return the same expense link.');
                assertTrue($expense->getFirstMedia('receipts') !== null, 'Factur-X document should be attached as the expense receipt.');
            } finally {
                config([
                    'superpdp.incoming_company_id' => $previousConfig['company'],
                    'superpdp.incoming_expense_category_id' => $previousConfig['category'],
                    'superpdp.incoming_creator_id' => $previousConfig['creator'],
                    'media-library.disk_name' => $previousConfig['disk'],
                    'filesystems.disks.superpdp_test_media' => $previousConfig['test_disk'],
                ]);
                File::deleteDirectory($mediaRoot);
                File::delete($pdfPath);
            }
        });
    },

    'incoming import blocks accounting mutation when ownership is not configured' => function (): void {
        withRolledBackDatabase(function (): void {
            $previous = [
                config('superpdp.incoming_company_id'),
                config('superpdp.incoming_expense_category_id'),
                config('superpdp.incoming_creator_id'),
            ];
            config([
                'superpdp.incoming_company_id' => null,
                'superpdp.incoming_expense_category_id' => null,
                'superpdp.incoming_creator_id' => null,
            ]);

            try {
                $sync = SuperPdpInvoiceSync::query()->create([
                    'direction' => 'in',
                    'superpdp_invoice_id' => 930006,
                    'external_id' => 'spdp-in-930006',
                    'status' => 'incoming_staged',
                    'metadata' => ['incoming' => ['summary' => []]],
                ]);

                try {
                    (new SuperPdpIncomingExpenseImporter(new SuperPdpSyncRepository))->import($sync);
                } catch (SuperPdpImportBlockedException $e) {
                    assertTrue(str_contains($e->getMessage(), 'requires company'), 'Missing ownership should produce an actionable block.');

                    return;
                }

                throw new RuntimeException('Expected import without configured ownership to be blocked.');
            } finally {
                config([
                    'superpdp.incoming_company_id' => $previous[0],
                    'superpdp.incoming_expense_category_id' => $previous[1],
                    'superpdp.incoming_creator_id' => $previous[2],
                ]);
            }
        });
    },
];
