<?php

use App\Models\Invoice;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\DB;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpOutgoingSubmissionService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;

function submissionTestWithRolledBackDatabase(callable $callback): void
{
    DB::beginTransaction();

    try {
        $callback();
    } finally {
        DB::rollBack();
    }
}

function submissionTestInvoiceFixture(int $id): Invoice
{
    return (new Invoice)->forceFill([
        'id' => $id,
        'company_id' => 990001,
        'invoice_number' => 'SUBMIT-'.$id,
    ]);
}

function submissionTestArtifact(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'superpdp-submit-');

    if ($path === false || file_put_contents($path, $contents) === false) {
        throw new RuntimeException('Could not create temporary submission artifact.');
    }

    return $path;
}

function submissionTestReadySync(string $artifactPath, string $format = 'cii', ?string $artifactHash = null): SuperPdpInvoiceSync
{
    $repository = new SuperPdpSyncRepository;
    $sync = $repository->recordPreparedOutgoingInvoice(
        invoice: submissionTestInvoiceFixture(random_int(910000, 919999)),
        externalId: substr('submit-'.bin2hex(random_bytes(8)), 0, 36),
        processingRule: 'B2B',
        payloadHash: str_repeat('9', 64),
    );

    return $repository->recordOutgoingConversion(
        sync: $sync,
        format: $format,
        artifactPath: $artifactPath,
        artifactHash: $artifactHash ?: hash_file('sha256', $artifactPath),
        validationReport: ['data' => [['is_valid' => true]]],
        validationPassed: true,
    );
}

function submissionTestClient(array $responses, array &$history): SuperPdpClient
{
    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $history = [];
    $stack->push(Middleware::history($history));

    $http = new GuzzleClient([
        'base_uri' => 'https://api.superpdp.test',
        'handler' => $stack,
        'http_errors' => false,
    ]);

    return new SuperPdpClient([
        'base_url' => 'https://api.superpdp.test',
        'access_token' => 'test-token',
    ], $http);
}

return [
    'builds a submission artifact from a ready validated sync row' => function (): void {
        $path = submissionTestArtifact('<?xml version="1.0"?><Invoice/>');

        try {
            submissionTestWithRolledBackDatabase(function () use ($path): void {
                $sync = submissionTestReadySync($path, 'ubl');
                $artifact = (new SuperPdpOutgoingSubmissionService(new SuperPdpSyncRepository))->artifactFor($sync);

                assertSameValue('ubl', $artifact['format'], 'Artifact format should come from converted metadata.');
                assertSameValue($path, $artifact['path'], 'Artifact path should come from converted metadata.');
                assertSameValue('application/xml', $artifact['mime_type'], 'UBL artifacts should submit as XML.');
                assertSameValue(hash_file('sha256', $path), $artifact['hash'], 'Artifact hash should be recomputed from disk.');
            });
        } finally {
            @unlink($path);
        }
    },

    'rejects ready sync rows when the artifact hash changed on disk' => function (): void {
        $path = submissionTestArtifact('<?xml version="1.0"?><Invoice/>');

        try {
            submissionTestWithRolledBackDatabase(function () use ($path): void {
                $sync = submissionTestReadySync($path, 'cii', str_repeat('0', 64));

                try {
                    (new SuperPdpOutgoingSubmissionService(new SuperPdpSyncRepository))->artifactFor($sync);
                } catch (RuntimeException $e) {
                    assertTrue(str_contains($e->getMessage(), 'hash mismatch'), 'Changed artifacts must be rejected.');

                    return;
                }

                throw new RuntimeException('Expected artifact hash mismatch to be rejected.');
            });
        } finally {
            @unlink($path);
        }
    },

    'submits a ready artifact and records the returned SUPER PDP invoice id' => function (): void {
        $path = submissionTestArtifact('<?xml version="1.0"?><Invoice/>');

        try {
            submissionTestWithRolledBackDatabase(function () use ($path): void {
                $sync = submissionTestReadySync($path, 'cii');
                $history = [];
                $client = submissionTestClient([
                    new Response(200, ['Content-Type' => 'application/json'], json_encode([
                        'id' => 987654321,
                        'events' => [['status_code' => 'api:uploaded']],
                    ], JSON_THROW_ON_ERROR)),
                ], $history);

                $submitted = (new SuperPdpOutgoingSubmissionService(new SuperPdpSyncRepository))->submit($sync, $client, pollEvents: false);

                assertSameValue(987654321, (int) $submitted->superpdp_invoice_id, 'Submitted sync should keep the SUPER PDP invoice id.');
                assertSameValue('submitted', $submitted->status, 'Submitted sync should retain its local workflow status.');
                assertSameValue('api:uploaded', $submitted->remote_status, 'Submitted sync should retain the returned remote event status.');
                assertSameValue('application/xml', $submitted->metadata['submission']['mime_type'], 'Submission metadata should retain MIME type.');
                assertSameValue(hash_file('sha256', $path), $submitted->metadata['submission']['artifact_hash'], 'Submission metadata should retain artifact hash.');
                assertSameValue(1, count($history), 'Submission without event polling should make one API request.');

                $request = $history[0]['request'];
                parse_str($request->getUri()->getQuery(), $query);

                assertSameValue('POST', $request->getMethod(), 'Submission should use POST.');
                assertSameValue('/v1.beta/invoices', $request->getUri()->getPath(), 'Submission should hit the invoice creation endpoint.');
                assertSameValue($sync->external_id, $query['external_id'] ?? null, 'Submission should send the prepared external_id.');
                assertSameValue('B2B', $query['processing_rule'] ?? null, 'Submission should send the processing rule.');
                assertSameValue('application/xml', $request->getHeaderLine('Content-Type'), 'Submission should upload XML for CII.');
                assertSameValue('Bearer test-token', $request->getHeaderLine('Authorization'), 'Submission should be authenticated.');
            });
        } finally {
            @unlink($path);
        }
    },

    'keeps successful submission evidence when the initial lifecycle poll fails' => function (): void {
        $path = submissionTestArtifact('<?xml version="1.0"?><Invoice/>');

        try {
            submissionTestWithRolledBackDatabase(function () use ($path): void {
                $sync = submissionTestReadySync($path, 'cii');
                $history = [];
                $client = submissionTestClient([
                    new Response(200, ['Content-Type' => 'application/json'], json_encode([
                        'id' => 987654322,
                        'events' => [['status_code' => 'api:uploaded']],
                    ], JSON_THROW_ON_ERROR)),
                    new Response(503, ['Content-Type' => 'application/json'], '{"message":"temporary lifecycle outage"}'),
                ], $history);

                $submitted = (new SuperPdpOutgoingSubmissionService(new SuperPdpSyncRepository))->submit($sync, $client);

                assertSameValue('submitted', $submitted->status, 'Recoverable event polling failure must not erase successful submission.');
                assertSameValue(987654322, (int) $submitted->superpdp_invoice_id, 'Remote submission id must remain durable.');
                assertSameValue(2, count($history), 'Submission should attempt one initial lifecycle poll.');
            });
        } finally {
            @unlink($path);
        }
    },

    'refuses to submit a sync row from another InvoiceShelf company' => function (): void {
        $path = submissionTestArtifact('<?xml version="1.0"?><Invoice/>');
        $previousCompanyId = config('superpdp.invoiceshelf_company_id');

        try {
            submissionTestWithRolledBackDatabase(function () use ($path): void {
                $sync = submissionTestReadySync($path, 'cii');
                $history = [];
                $client = submissionTestClient([], $history);
                config(['superpdp.invoiceshelf_company_id' => 990002]);

                try {
                    (new SuperPdpOutgoingSubmissionService(new SuperPdpSyncRepository))->submit($sync, $client, pollEvents: false);
                } catch (RuntimeException $e) {
                    assertTrue(str_contains($e->getMessage(), 'configured InvoiceShelf company'), 'Cross-company submission should fail with a clear scope error.');
                    assertSameValue(0, count($history), 'Cross-company submission must fail before an API request is sent.');

                    return;
                }

                throw new RuntimeException('Expected cross-company submission to be rejected.');
            });
        } finally {
            config(['superpdp.invoiceshelf_company_id' => $previousCompanyId]);
            @unlink($path);
        }
    },

    'allows retrying a previously failed unsubmitted artifact' => function (): void {
        $path = submissionTestArtifact('<?xml version="1.0"?><Invoice/>');

        try {
            submissionTestWithRolledBackDatabase(function () use ($path): void {
                $sync = submissionTestReadySync($path, 'cii');
                $sync->forceFill([
                    'status' => 'submission_failed',
                    'last_error' => 'Temporary API outage',
                ])->save();

                $artifact = (new SuperPdpOutgoingSubmissionService(new SuperPdpSyncRepository))->artifactFor($sync->fresh());

                assertSameValue($path, $artifact['path'], 'Retryable submission failures should still expose the validated artifact.');
                assertSameValue('application/xml', $artifact['mime_type'], 'Retryable submission failures should retain MIME type.');
            });
        } finally {
            @unlink($path);
        }
    },

    'rejects sync rows that have already been submitted' => function (): void {
        $path = submissionTestArtifact('<?xml version="1.0"?><Invoice/>');

        try {
            submissionTestWithRolledBackDatabase(function () use ($path): void {
                $sync = submissionTestReadySync($path, 'cii');
                $sync->forceFill(['superpdp_invoice_id' => 1234])->save();

                try {
                    (new SuperPdpOutgoingSubmissionService(new SuperPdpSyncRepository))->artifactFor($sync->fresh());
                } catch (RuntimeException $e) {
                    assertTrue(str_contains($e->getMessage(), 'already been submitted'), 'Already submitted sync rows should be rejected.');

                    return;
                }

                throw new RuntimeException('Expected already-submitted sync row to be rejected.');
            });
        } finally {
            @unlink($path);
        }
    },
];
