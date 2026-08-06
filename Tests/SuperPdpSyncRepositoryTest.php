<?php

use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;

function withRolledBackDatabase(callable $callback): void
{
    DB::beginTransaction();

    try {
        $callback();
    } finally {
        DB::rollBack();
    }
}

function repositoryInvoiceFixture(int $id = 900001): Invoice
{
    return (new Invoice)->forceFill([
        'id' => $id,
        'company_id' => 990001,
        'invoice_number' => 'TEST-'.$id,
    ]);
}

function uniqueExternalId(string $prefix): string
{
    return substr($prefix.'-'.bin2hex(random_bytes(6)), 0, 36);
}

return [
    'records prepared outgoing invoices without marking them submitted' => function (): void {
        withRolledBackDatabase(function (): void {
            $repository = new SuperPdpSyncRepository;
            $invoice = repositoryInvoiceFixture();
            $sync = $repository->recordPreparedOutgoingInvoice(
                invoice: $invoice,
                externalId: uniqueExternalId('test-prepared'),
                processingRule: 'B2B',
                payloadHash: str_repeat('a', 64),
                metadata: [
                    'source' => 'repository-test',
                    'json_path' => '/tmp/invoice.json',
                ],
            );

            assertSameValue('prepared', $sync->status, 'Prepared sync rows should not look submitted.');
            assertSameValue(990001, (int) $sync->company_id, 'Prepared sync rows should retain their InvoiceShelf company scope.');
            assertSameValue(900001, (int) $sync->invoice_id, 'Prepared sync row should reference the InvoiceShelf invoice id.');
            assertSameValue(null, $sync->submitted_at, 'Prepared sync rows should not set submitted_at.');
            assertSameValue('repository-test', $sync->metadata['prepared']['source'], 'Prepared metadata source should be retained.');
            assertSameValue('/tmp/invoice.json', $sync->metadata['prepared']['json_path'], 'Prepared metadata artifact path should be retained.');
        });
    },

    'records converted and validated outgoing artifacts as ready to submit' => function (): void {
        withRolledBackDatabase(function (): void {
            $repository = new SuperPdpSyncRepository;
            $sync = $repository->recordPreparedOutgoingInvoice(
                invoice: repositoryInvoiceFixture(900002),
                externalId: uniqueExternalId('test-converted'),
                processingRule: 'B2B',
                payloadHash: str_repeat('b', 64),
            );

            $sync = $repository->recordOutgoingConversion(
                sync: $sync,
                format: 'cii',
                artifactPath: '/tmp/invoice.xml',
                artifactHash: str_repeat('c', 64),
                validationReport: ['data' => [['is_valid' => true]]],
                validationPassed: true,
            );

            assertSameValue('ready_to_submit', $sync->status, 'Validated converted artifacts should become ready to submit.');
            assertSameValue('cii', $sync->metadata['converted']['format'], 'Converted metadata should retain the artifact format.');
            assertSameValue('/tmp/invoice.xml', $sync->metadata['converted']['artifact_path'], 'Converted metadata should retain artifact path.');
            assertSameValue(true, $sync->metadata['validation']['passed'], 'Validation metadata should retain the validation result.');
            assertSameValue(null, $sync->last_error, 'Successful validation should clear last_error.');
        });
    },

    'clears stale conversion metadata when an outgoing invoice is prepared again' => function (): void {
        withRolledBackDatabase(function (): void {
            $repository = new SuperPdpSyncRepository;
            $invoice = repositoryInvoiceFixture(900004);
            $sync = $repository->recordPreparedOutgoingInvoice(
                invoice: $invoice,
                externalId: uniqueExternalId('test-stale'),
                processingRule: 'B2B',
                payloadHash: str_repeat('f', 64),
                metadata: [
                    'invoice_pdf_path' => '/tmp/old-invoiceshelf.pdf',
                    'invoice_pdf_hash' => str_repeat('0', 64),
                ],
            );
            $sync = $repository->recordOutgoingConversion(
                sync: $sync,
                format: 'ubl',
                artifactPath: '/tmp/old.xml',
                artifactHash: str_repeat('1', 64),
                validationReport: ['data' => [['is_valid' => false]]],
                validationPassed: false,
            );

            assertSameValue('validation_failed', $sync->status, 'Fixture should start with stale validation metadata.');

            $sync = $repository->recordPreparedOutgoingInvoice(
                invoice: $invoice,
                externalId: uniqueExternalId('test-stale-new'),
                processingRule: 'B2B',
                payloadHash: str_repeat('2', 64),
            );

            assertSameValue('prepared', $sync->status, 'Re-preparation should reset status to prepared.');
            assertTrue(! array_key_exists('converted', $sync->metadata), 'Re-preparation should clear stale converted metadata.');
            assertTrue(! array_key_exists('validation', $sync->metadata), 'Re-preparation should clear stale validation metadata.');
            assertTrue(! array_key_exists('invoice_pdf_path', $sync->metadata['prepared']), 'Non-Factur-X re-preparation should clear a stale source PDF.');
            assertSameValue(null, $sync->last_error, 'Re-preparation should clear stale last_error.');
        });
    },

    'refuses to overwrite an already submitted outgoing sync row' => function (): void {
        withRolledBackDatabase(function (): void {
            SuperPdpInvoiceSync::query()->create([
                'invoice_id' => 900003,
                'direction' => 'out',
                'external_id' => uniqueExternalId('test-submitted'),
                'processing_rule' => 'B2B',
                'superpdp_invoice_id' => 123456,
                'payload_hash' => str_repeat('d', 64),
                'status' => 'submitted',
                'submitted_at' => Carbon::now(),
                'metadata' => [],
            ]);

            try {
                (new SuperPdpSyncRepository)->recordPreparedOutgoingInvoice(
                    invoice: repositoryInvoiceFixture(900003),
                    externalId: uniqueExternalId('test-overwrite'),
                    processingRule: 'B2B',
                    payloadHash: str_repeat('e', 64),
                );
            } catch (RuntimeException $e) {
                assertTrue(str_contains($e->getMessage(), 'refusing to overwrite'), 'Submitted rows should be protected.');

                return;
            }

            throw new RuntimeException('Expected submitted sync row overwrite to be rejected.');
        });
    },
];
