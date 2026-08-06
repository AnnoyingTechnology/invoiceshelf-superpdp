<?php

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use GuzzleHttp\Client as ManualGuzzleClient;
use GuzzleHttp\Handler\MockHandler as ManualMockHandler;
use GuzzleHttp\HandlerStack as ManualHandlerStack;
use GuzzleHttp\Middleware as ManualMiddleware;
use GuzzleHttp\Psr7\Response as ManualResponse;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpHttpException;
use Modules\SuperPdp\Http\Controllers\SuperPdpManualOperationsController;
use Modules\SuperPdp\Services\InvoiceShelfInvoiceMapper;
use Modules\SuperPdp\Services\InvoiceShelfInvoicePdfService;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpArtifactStore;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpIncomingExpenseImporter;
use Modules\SuperPdp\Services\SuperPdpIncomingInvoiceService;
use Modules\SuperPdp\Services\SuperPdpManualOperationsService;
use Modules\SuperPdp\Services\SuperPdpOutgoingPreparationService;
use Modules\SuperPdp\Services\SuperPdpOutgoingSubmissionService;
use Modules\SuperPdp\Services\SuperPdpRecipientDirectoryService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Modules\SuperPdp\Services\SuperPdpValidationService;

function manualOperationsClient(array $responses = [], array &$history = []): SuperPdpClient
{
    $mock = new ManualMockHandler($responses);
    $stack = ManualHandlerStack::create($mock);
    $history = [];
    $stack->push(ManualMiddleware::history($history));
    $http = new ManualGuzzleClient([
        'base_uri' => 'https://api.superpdp.test',
        'handler' => $stack,
        'http_errors' => false,
    ]);

    return new SuperPdpClient([
        'base_url' => 'https://api.superpdp.test',
        'access_token' => 'manual-test-token',
    ], $http);
}

function manualOperationsService(SuperPdpClient $client): SuperPdpManualOperationsService
{
    $repository = new SuperPdpSyncRepository;
    $mapper = new InvoiceShelfInvoiceMapper;
    $artifacts = new SuperPdpArtifactStore;

    return new SuperPdpManualOperationsService(
        $mapper,
        new SuperPdpOutgoingPreparationService(
            $mapper,
            $client,
            $repository,
            $artifacts,
            new SuperPdpValidationService,
            new SuperPdpRecipientDirectoryService($client),
            new InvoiceShelfInvoicePdfService,
        ),
        new SuperPdpOutgoingSubmissionService($repository),
        new SuperPdpIncomingInvoiceService($client, $repository, $artifacts),
        new SuperPdpIncomingExpenseImporter($repository),
        $repository,
        $client,
        new SuperPdpAccountGuard($client),
    );
}

function manualOperationsCompany(string $name): Company
{
    return Company::query()->create([
        'name' => $name,
        'unique_hash' => Str::random(20),
        'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
    ]);
}

function manualOperationsInvoice(int $companyId, string $number, string $status = Invoice::STATUS_SENT): Invoice
{
    return Invoice::query()->create([
        'invoice_date' => '2026-08-01',
        'due_date' => '2026-08-31',
        'invoice_number' => $number,
        'status' => $status,
        'paid_status' => Invoice::STATUS_UNPAID,
        'tax_per_item' => 'NO',
        'discount_per_item' => 'NO',
        'sub_total' => 10000,
        'total' => 12000,
        'tax' => 2000,
        'due_amount' => 12000,
        'company_id' => $companyId,
    ]);
}

return [
    'remote company guard rejects credentials for a different configured company number' => function (): void {
        $previousNumber = config('superpdp.company_number');
        config(['superpdp.company_number' => '123456789']);

        try {
            $history = [];
            $client = manualOperationsClient([
                new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode([
                    'id' => 21,
                    'env' => 'production',
                    'number' => '987654321',
                ], JSON_THROW_ON_ERROR)),
            ], $history);

            try {
                (new SuperPdpAccountGuard($client))->company(allowProduction: true);
            } catch (RuntimeException $e) {
                assertTrue(str_contains($e->getMessage(), 'does not match'), 'Wrong remote company credentials should fail clearly.');
                assertSameValue(1, count($history), 'Company mismatch should stop after the identity check.');

                return;
            }

            throw new RuntimeException('Expected remote company mismatch to be rejected.');
        } finally {
            config(['superpdp.company_number' => $previousNumber]);
        }
    },

    'manual workspace lists only eligible invoices for the selected company without leaking sync metadata' => function (): void {
        withRolledBackDatabase(function (): void {
            $previousCompany = config('superpdp.invoiceshelf_company_id');
            $company = manualOperationsCompany('Manual workspace company');
            $other = manualOperationsCompany('Other manual company');
            config(['superpdp.invoiceshelf_company_id' => $company->id]);

            try {
                $eligible = manualOperationsInvoice($company->id, 'MANUAL-ELIGIBLE');
                manualOperationsInvoice($company->id, 'MANUAL-DRAFT', Invoice::STATUS_DRAFT);
                manualOperationsInvoice($other->id, 'MANUAL-OTHER');
                SuperPdpInvoiceSync::query()->create([
                    'company_id' => $company->id,
                    'invoice_id' => $eligible->id,
                    'direction' => 'out',
                    'external_id' => uniqueExternalId('manual-workspace'),
                    'status' => 'ready_to_submit',
                    'metadata' => ['secret_provider_payload' => 'must-not-be-returned'],
                ]);
                $history = [];
                $workspace = manualOperationsService(manualOperationsClient([], $history))->workspace((int) $company->id);
                $encoded = json_encode($workspace, JSON_THROW_ON_ERROR);

                assertSameValue(1, count($workspace['outgoing']), 'Only one eligible selected-company invoice should be listed.');
                assertSameValue('MANUAL-ELIGIBLE', $workspace['outgoing'][0]['invoice_number'], 'The eligible invoice should be listed.');
                assertTrue(! str_contains($encoded, 'must-not-be-returned'), 'Manual workspace must redact stored provider metadata.');
                assertSameValue(0, count($history), 'Loading the workspace must not call SUPER PDP.');
            } finally {
                config(['superpdp.invoiceshelf_company_id' => $previousCompany]);
            }
        });
    },

    'manual incoming discovery is latest-first read-only and does not advance the scheduler cursor' => function (): void {
        withRolledBackDatabase(function (): void {
            $previous = [
                'company' => config('superpdp.invoiceshelf_company_id'),
                'enabled' => config('superpdp.enabled'),
                'token' => config('superpdp.access_token'),
            ];
            $company = manualOperationsCompany('Manual discovery company');
            config([
                'superpdp.invoiceshelf_company_id' => $company->id,
                'superpdp.enabled' => true,
                'superpdp.access_token' => 'configured-test-token',
            ]);

            try {
                $initialCursor = (new SuperPdpSyncRepository)->nextIncomingStartingAfterId();
                $history = [];
                $client = manualOperationsClient([
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'company_verification_status' => 'verified',
                    ], JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'id' => 22,
                        'env' => 'production',
                    ], JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'data' => [[
                            'id' => 980001,
                            'direction' => 'in',
                            'events' => [['id' => 1, 'status_code' => 'fr:received']],
                        ]],
                        'has_after' => false,
                    ], JSON_THROW_ON_ERROR)),
                ], $history);

                $preview = manualOperationsService($client)->previewIncoming((int) $company->id, 25);
                parse_str($history[2]['request']->getUri()->getQuery(), $query);

                assertSameValue(980001, $preview['rows'][0]['id'], 'Incoming discovery should return the provider invoice.');
                assertSameValue('in', $query['direction'] ?? null, 'Incoming discovery must use provider direction filtering.');
                assertSameValue('desc', $query['order'] ?? null, 'Manual discovery should inspect newest invoices first.');
                assertSameValue(0, SuperPdpInvoiceSync::query()->where('company_id', $company->id)->count(), 'Preview must not create synchronization rows.');
                assertSameValue($initialCursor, (new SuperPdpSyncRepository)->nextIncomingStartingAfterId(), 'Preview must not advance the scheduler cursor.');
            } finally {
                config([
                    'superpdp.invoiceshelf_company_id' => $previous['company'],
                    'superpdp.enabled' => $previous['enabled'],
                    'superpdp.access_token' => $previous['token'],
                ]);
            }
        });
    },

    'manual receive verifies direction and stages both incoming documents without creating an Expense' => function (): void {
        withRolledBackDatabase(function (): void {
            $directory = sys_get_temp_dir().'/superpdp-manual-receive-'.bin2hex(random_bytes(6));
            $previous = [
                'company' => config('superpdp.invoiceshelf_company_id'),
                'enabled' => config('superpdp.enabled'),
                'token' => config('superpdp.access_token'),
                'incoming' => config('superpdp.incoming_artifact_path'),
            ];
            $company = manualOperationsCompany('Manual receive company');
            config([
                'superpdp.invoiceshelf_company_id' => $company->id,
                'superpdp.enabled' => true,
                'superpdp.access_token' => 'configured-test-token',
                'superpdp.incoming_artifact_path' => $directory,
            ]);

            try {
                $envelope = incomingEnvelope(980010);
                $history = [];
                $client = manualOperationsClient([
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode(['company_verification_status' => 'verified'], JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode(['id' => 24, 'env' => 'production'], JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode($envelope, JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/pdf'], "%PDF-1.7\nmanual fixture"),
                ], $history);

                $received = manualOperationsService($client)->receiveIncoming((int) $company->id, 980010);

                assertSameValue('incoming_staged', $received['status'], 'Manual receive should stage the incoming invoice.');
                assertSameValue(null, $received['expense_id'], 'Receiving documents must not create an InvoiceShelf Expense.');
                assertSameValue(true, $received['artifacts']['en16931']['available'], 'Received EN16931 JSON should be available.');
                assertSameValue(true, $received['artifacts']['factur_x']['available'], 'Received Factur-X PDF should be available.');
                assertSameValue(4, count($history), 'Manual receive should perform account checks and download only the selected invoice documents.');
            } finally {
                config([
                    'superpdp.invoiceshelf_company_id' => $previous['company'],
                    'superpdp.enabled' => $previous['enabled'],
                    'superpdp.access_token' => $previous['token'],
                    'superpdp.incoming_artifact_path' => $previous['incoming'],
                ]);
                File::deleteDirectory($directory);
            }
        });
    },

    'manual submission requires the exact invoice number and is idempotent after success' => function (): void {
        withRolledBackDatabase(function (): void {
            $directory = sys_get_temp_dir().'/superpdp-manual-submit-'.bin2hex(random_bytes(6));
            File::ensureDirectoryExists($directory);
            $artifactPath = $directory.'/invoice.xml';
            File::put($artifactPath, '<?xml version="1.0"?><Invoice/>');
            $previous = [
                'company' => config('superpdp.invoiceshelf_company_id'),
                'enabled' => config('superpdp.enabled'),
                'token' => config('superpdp.access_token'),
                'outgoing' => config('superpdp.outgoing_artifact_path'),
            ];
            $company = manualOperationsCompany('Manual submission company');
            config([
                'superpdp.invoiceshelf_company_id' => $company->id,
                'superpdp.enabled' => true,
                'superpdp.access_token' => 'configured-test-token',
                'superpdp.outgoing_artifact_path' => $directory,
            ]);

            try {
                $invoice = manualOperationsInvoice($company->id, 'SEND-ME-001');
                $repository = new SuperPdpSyncRepository;
                $sync = $repository->recordPreparedOutgoingInvoice(
                    $invoice,
                    'is-'.$company->id.'-'.$invoice->id,
                    'B2B',
                    str_repeat('1', 64),
                );
                $sync = $repository->recordOutgoingConversion(
                    $sync,
                    'cii',
                    $artifactPath,
                    hash_file('sha256', $artifactPath),
                    ['data' => [['is_valid' => true]]],
                    true,
                );
                $history = [];
                $client = manualOperationsClient([
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode(['company_verification_status' => 'verified'], JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode(['id' => 23, 'env' => 'production'], JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'id' => 980002,
                        'events' => [['status_code' => 'api:uploaded']],
                    ], JSON_THROW_ON_ERROR)),
                    new ManualResponse(200, ['Content-Type' => 'application/json'], json_encode([
                        'data' => [['id' => 980003, 'status_code' => 'api:uploaded', 'created_at' => '2026-08-05T12:00:00Z']],
                    ], JSON_THROW_ON_ERROR)),
                ], $history);
                $service = manualOperationsService($client);

                try {
                    $service->submitOutgoing((int) $company->id, (int) $sync->id, 'wrong-number');
                    throw new RuntimeException('Expected incorrect confirmation to be rejected.');
                } catch (RuntimeException $e) {
                    assertTrue(str_contains($e->getMessage(), 'exact InvoiceShelf invoice number'), 'Confirmation failure should be actionable.');
                }

                assertSameValue(0, count($history), 'Incorrect confirmation must fail before any provider call.');
                $submitted = $service->submitOutgoing((int) $company->id, (int) $sync->id, 'SEND-ME-001');
                $submittedAgain = $service->submitOutgoing((int) $company->id, (int) $sync->id, 'SEND-ME-001');

                assertSameValue(980002, $submitted['superpdp_invoice_id'], 'Successful manual submission should retain provider evidence.');
                assertSameValue(980002, $submittedAgain['superpdp_invoice_id'], 'Repeated manual submission should return the existing evidence.');
                assertSameValue(4, count($history), 'Repeated manual submission must not issue another provider request.');
            } finally {
                config([
                    'superpdp.invoiceshelf_company_id' => $previous['company'],
                    'superpdp.enabled' => $previous['enabled'],
                    'superpdp.access_token' => $previous['token'],
                    'superpdp.outgoing_artifact_path' => $previous['outgoing'],
                ]);
                File::deleteDirectory($directory);
            }
        });
    },

    'manual artifact access verifies configured storage containment and content hash' => function (): void {
        withRolledBackDatabase(function (): void {
            $directory = sys_get_temp_dir().'/superpdp-manual-artifact-'.bin2hex(random_bytes(6));
            File::ensureDirectoryExists($directory);
            $path = $directory.'/invoice.json';
            $invoicePdfPath = $directory.'/invoice-invoiceshelf.pdf';
            File::put($path, "{\"number\":\"SAFE\"}\n");
            File::put($invoicePdfPath, "%PDF-1.7 InvoiceShelf branding\n");
            $previous = [
                config('superpdp.invoiceshelf_company_id'),
                config('superpdp.outgoing_artifact_path'),
            ];
            $company = manualOperationsCompany('Manual artifact company');
            config([
                'superpdp.invoiceshelf_company_id' => $company->id,
                'superpdp.outgoing_artifact_path' => $directory,
            ]);

            try {
                $invoice = manualOperationsInvoice($company->id, 'ARTIFACT-001');
                $sync = (new SuperPdpSyncRepository)->recordPreparedOutgoingInvoice(
                    $invoice,
                    'is-'.$company->id.'-'.$invoice->id,
                    'B2B',
                    str_repeat('2', 64),
                    [
                        'json_path' => $path,
                        'json_artifact_hash' => hash_file('sha256', $path),
                        'invoice_number' => $invoice->invoice_number,
                        'invoice_pdf_path' => $invoicePdfPath,
                        'invoice_pdf_hash' => hash_file('sha256', $invoicePdfPath),
                        'invoice_pdf_origin' => 'rendered',
                    ],
                );
                $history = [];
                $service = manualOperationsService(manualOperationsClient([], $history));
                $detail = $service->syncDetail((int) $company->id, (int) $sync->id);
                $artifact = $service->artifact((int) $company->id, (int) $sync->id, 'en16931');
                $invoicePdfArtifact = $service->artifact((int) $company->id, (int) $sync->id, 'invoice_pdf');

                assertSameValue(realpath($path), $artifact['path'], 'Verified artifact should resolve to its stored file.');
                assertSameValue(realpath($invoicePdfPath), $invoicePdfArtifact['path'], 'The exact InvoiceShelf visual PDF should be reviewable.');
                assertSameValue(true, $detail['artifacts']['invoice_pdf']['available'], 'Evidence should expose the intact InvoiceShelf visual PDF.');
                assertTrue(! str_contains(json_encode($detail, JSON_THROW_ON_ERROR), $directory), 'Evidence response must not expose server filesystem paths.');

                File::put($path, "tampered\n");

                try {
                    $service->artifact((int) $company->id, (int) $sync->id, 'en16931');
                } catch (RuntimeException $e) {
                    assertTrue(str_contains($e->getMessage(), 'integrity check'), 'Changed artifact content should be rejected.');

                    return;
                }

                throw new RuntimeException('Expected a changed artifact to be rejected.');
            } finally {
                config([
                    'superpdp.invoiceshelf_company_id' => $previous[0],
                    'superpdp.outgoing_artifact_path' => $previous[1],
                ]);
                File::deleteDirectory($directory);
            }
        });
    },

    'manual API returns actionable provider validation rules without XML paths' => function (): void {
        $providerMessage = implode("\n", [
            '[BR-CO-15]-Invoice totals are inconsistent. at /*:CrossIndustryInvoice[1]/*:Totals[1]',
            'BR-FR-05/BT-22 : La mention PMT est absente. at /*:CrossIndustryInvoice[1]/*:Document[1]',
        ]);
        $exception = new SuperPdpHttpException(400, json_encode([
            'http_status_code' => 400,
            'message' => $providerMessage,
        ], JSON_THROW_ON_ERROR));
        $method = new ReflectionMethod(SuperPdpManualOperationsController::class, 'error');
        $response = $method->invoke(new SuperPdpManualOperationsController, $exception, 'Fallback');
        $payload = $response->getData(true);

        assertSameValue(422, $response->getStatusCode(), 'Provider invoice rejection should be an actionable validation response.');
        assertSameValue(2, count($payload['issues']), 'Each provider validation rule should be returned.');
        assertTrue(str_contains($payload['issues'][0]['message'], 'BR-CO-15'), 'Provider rule code should be retained.');
        assertTrue(! str_contains(json_encode($payload, JSON_THROW_ON_ERROR), 'CrossIndustryInvoice'), 'Internal XML paths should not be exposed in the interface.');
    },

    'manual API returns actionable provider recipient pre-check failures' => function (): void {
        $exception = new SuperPdpHttpException(400, json_encode([
            'http_status_code' => 400,
            'message' => 'pre-check: receiver address <0225:123456789> does not exist in peppol directory',
        ], JSON_THROW_ON_ERROR));
        $method = new ReflectionMethod(SuperPdpManualOperationsController::class, 'error');
        $response = $method->invoke(new SuperPdpManualOperationsController, $exception, 'Fallback');
        $payload = $response->getData(true);

        assertSameValue(422, $response->getStatusCode(), 'Provider recipient rejection should be an actionable validation response.');
        assertTrue(str_contains($payload['issues'][0]['message'], 'receiver address'), 'Recipient pre-check detail should reach the operator.');
    },

    'manual API uses InvoiceShelf authentication and selected-company ownership' => function (): void {
        Auth::forgetGuards();
        $unauthenticated = Request::create('/api/v1/superpdp/manual', 'GET', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_COMPANY' => '1',
        ]);
        $unauthenticatedResponse = app(Kernel::class)->handle($unauthenticated);
        assertSameValue(401, $unauthenticatedResponse->getStatusCode(), 'Manual API must reject unauthenticated requests.');

        withRolledBackDatabase(function (): void {
            $previousCompany = config('superpdp.invoiceshelf_company_id');
            $owner = User::query()->create([
                'name' => 'Manual SUPER PDP owner',
                'email' => 'manual-owner-'.Str::lower(Str::random(8)).'@example.test',
                'role' => 'super admin',
                'password' => bcrypt(Str::random(24)),
            ]);
            $member = User::query()->create([
                'name' => 'Manual SUPER PDP member',
                'email' => 'manual-member-'.Str::lower(Str::random(8)).'@example.test',
                'role' => 'user',
                'password' => bcrypt(Str::random(24)),
            ]);
            $company = manualOperationsCompany('Manual API company');
            $company->forceFill(['owner_id' => $owner->id])->save();
            $owner->companies()->attach($company->id);
            $member->companies()->attach($company->id);
            config(['superpdp.invoiceshelf_company_id' => $company->id]);

            try {
                Auth::guard('web')->login($member);
                $memberRequest = Request::create('/api/v1/superpdp/manual', 'GET', server: [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_COMPANY' => (string) $company->id,
                ]);
                assertSameValue(403, app(Kernel::class)->handle($memberRequest)->getStatusCode(), 'Company member must not access manual operations.');
                Auth::guard('web')->logout();

                Auth::forgetGuards();
                Auth::guard('web')->login($owner);
                $ownerRequest = Request::create('/api/v1/superpdp/manual', 'GET', server: [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_COMPANY' => (string) $company->id,
                ]);
                assertSameValue(200, app(Kernel::class)->handle($ownerRequest)->getStatusCode(), 'Selected-company owner should access manual operations.');
            } finally {
                Auth::guard('web')->logout();
                config(['superpdp.invoiceshelf_company_id' => $previousCompany]);
            }
        });
    },
];
