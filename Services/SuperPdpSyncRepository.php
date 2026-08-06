<?php

namespace Modules\SuperPdp\Services;

use App\Models\Expense;
use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Modules\SuperPdp\Entities\SuperPdpInvoiceEvent;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Entities\SuperPdpSyncCursor;
use RuntimeException;

class SuperPdpSyncRepository
{
    public function recordPreparedOutgoingInvoice(
        Invoice $invoice,
        string $externalId,
        ?string $processingRule,
        string $payloadHash,
        array $metadata = [],
    ): SuperPdpInvoiceSync {
        $invoiceId = (int) $invoice->getKey();

        if ($invoiceId <= 0) {
            throw new RuntimeException('Cannot record SUPER PDP preparation for an unsaved InvoiceShelf invoice.');
        }

        $existing = SuperPdpInvoiceSync::query()
            ->where('direction', 'out')
            ->where('invoice_id', $invoiceId)
            ->first();

        if ($existing && ($existing->superpdp_invoice_id || $existing->submitted_at)) {
            throw new RuntimeException('Invoice '.$invoiceId.' already has a submitted SUPER PDP sync row; refusing to overwrite it.');
        }

        $values = [
            'company_id' => $invoice->company_id ?: null,
            'invoice_id' => $invoiceId,
            'direction' => 'out',
            'external_id' => $externalId,
            'processing_rule' => $processingRule,
            'payload_hash' => $payloadHash,
            'status' => 'prepared',
            'remote_status' => null,
            'status_codes' => [],
            'last_error' => null,
            'metadata' => $this->mergeMetadata($this->withoutMetadataKeys($existing?->metadata ?? [], [
                'prepared',
                'converted',
                'validation',
                'failure',
            ]), [
                'prepared' => $metadata + [
                    'payload_hash' => $payloadHash,
                    'prepared_at' => Carbon::now()->toIso8601String(),
                ],
            ]),
        ];

        if ($existing) {
            $existing->forceFill($values)->save();

            return $existing->fresh();
        }

        return SuperPdpInvoiceSync::query()->create($values);
    }

    public function recordOutgoingPreparationFailure(
        Invoice $invoice,
        string $externalId,
        string $status,
        string $message,
        ?Carbon $nextRetryAt = null,
        array $metadata = [],
    ): SuperPdpInvoiceSync {
        $sync = SuperPdpInvoiceSync::query()->firstOrNew([
            'direction' => 'out',
            'invoice_id' => (int) $invoice->getKey(),
        ]);

        if ($sync->exists && ($sync->superpdp_invoice_id || $sync->submitted_at)) {
            return $sync;
        }

        $sync->forceFill([
            'company_id' => $invoice->company_id ?: null,
            'external_id' => $externalId,
            'processing_rule' => config('superpdp.default_processing_rule'),
            'status' => $status,
            'remote_status' => null,
            'last_error' => $message,
            'next_retry_at' => $nextRetryAt,
            'metadata' => $this->mergeMetadata($sync->metadata ?? [], [
                'failure' => $metadata + [
                    'message' => $message,
                    'failed_at' => Carbon::now()->toIso8601String(),
                ],
            ]),
        ])->save();

        return $sync->fresh();
    }

    public function recordOutgoingConversion(
        SuperPdpInvoiceSync $sync,
        string $format,
        string $artifactPath,
        string $artifactHash,
        ?array $validationReport,
        ?bool $validationPassed,
    ): SuperPdpInvoiceSync {
        $status = match ($validationPassed) {
            true => 'ready_to_submit',
            false => 'validation_failed',
            default => 'converted',
        };

        $metadata = [
            'converted' => [
                'format' => $format,
                'artifact_path' => $artifactPath,
                'artifact_hash' => $artifactHash,
                'converted_at' => Carbon::now()->toIso8601String(),
            ],
        ];

        if ($validationReport !== null) {
            $metadata['validation'] = [
                'passed' => $validationPassed === true,
                'validated_at' => Carbon::now()->toIso8601String(),
                'report' => $validationReport,
            ];
        }

        $sync->forceFill([
            'status' => $status,
            'last_error' => $validationPassed === false ? 'Converted artifact failed SUPER PDP validation.' : null,
            'metadata' => $this->mergeMetadata($this->withoutMetadataKeys($sync->metadata ?? [], [
                'failure',
                'validation',
            ]), $metadata),
        ])->save();

        return $sync->fresh();
    }

    public function recordOutgoingFailure(
        SuperPdpInvoiceSync $sync,
        string $status,
        string $message,
        array $metadata = [],
        ?Carbon $nextRetryAt = null,
    ): SuperPdpInvoiceSync {
        $sync->forceFill([
            'status' => $status,
            'last_error' => $message,
            'next_retry_at' => $nextRetryAt,
            'metadata' => $this->mergeMetadata($sync->metadata ?? [], [
                'failure' => $metadata + [
                    'message' => $message,
                    'failed_at' => Carbon::now()->toIso8601String(),
                ],
            ]),
        ])->save();

        return $sync->fresh();
    }

    public function markProcessingStarted(SuperPdpInvoiceSync $sync): SuperPdpInvoiceSync
    {
        $sync->forceFill([
            'processing_attempts' => ((int) $sync->processing_attempts) + 1,
            'processing_started_at' => Carbon::now(),
            'next_retry_at' => null,
        ])->save();

        return $sync->fresh();
    }

    public function markProcessingCompleted(SuperPdpInvoiceSync $sync): SuperPdpInvoiceSync
    {
        $sync->forceFill([
            'processed_at' => Carbon::now(),
            'next_retry_at' => null,
        ])->save();

        return $sync->fresh();
    }

    public function recordOutgoingSubmission(
        SuperPdpInvoiceSync $sync,
        array $invoice,
        string $artifactPath,
        string $artifactHash,
        array $metadata = [],
    ): SuperPdpInvoiceSync {
        $superPdpInvoiceId = isset($invoice['id']) ? (int) $invoice['id'] : null;

        if (! $superPdpInvoiceId) {
            throw new RuntimeException('SUPER PDP invoice submission response did not include an id.');
        }

        if ($sync->direction !== 'out') {
            throw new RuntimeException('Cannot record outgoing submission on a non-outgoing sync row.');
        }

        if ($sync->superpdp_invoice_id && (int) $sync->superpdp_invoice_id !== $superPdpInvoiceId) {
            throw new RuntimeException('SUPER PDP sync row already references a different submitted invoice id.');
        }

        if (! $sync->external_id) {
            throw new RuntimeException('Cannot record outgoing submission without an external_id.');
        }

        $now = Carbon::now();

        $sync->forceFill([
            'direction' => 'out',
            'superpdp_invoice_id' => $superPdpInvoiceId,
            'status' => 'submitted',
            'remote_status' => $this->statusFromInvoice($invoice, null),
            'status_codes' => $this->statusCodesFromInvoice($invoice),
            'submitted_at' => $sync->submitted_at ?: $now,
            'last_synced_at' => $now,
            'last_error' => null,
            'metadata' => $this->mergeMetadata($this->withoutMetadataKeys($sync->metadata ?? [], [
                'failure',
            ]), [
                'submission' => $metadata + [
                    'artifact_path' => $artifactPath,
                    'artifact_hash' => $artifactHash,
                    'submitted_at' => $now->toIso8601String(),
                ],
                'invoice' => $invoice,
            ]),
        ])->save();

        return $sync->fresh();
    }

    public function recordSubmittedInvoice(
        array $invoice,
        string $externalId,
        string $direction,
        ?string $processingRule,
        ?string $payloadHash,
        array $metadata = [],
        ?int $companyId = null,
    ): SuperPdpInvoiceSync {
        $superPdpInvoiceId = isset($invoice['id']) ? (int) $invoice['id'] : null;

        return SuperPdpInvoiceSync::query()->updateOrCreate(
            ['external_id' => $externalId],
            [
                'company_id' => $companyId ?: $this->configuredCompanyId(),
                'direction' => $direction,
                'processing_rule' => $processingRule,
                'superpdp_invoice_id' => $superPdpInvoiceId,
                'payload_hash' => $payloadHash,
                'status' => 'submitted',
                'remote_status' => $this->statusFromInvoice($invoice, null),
                'status_codes' => $this->statusCodesFromInvoice($invoice),
                'submitted_at' => Carbon::now(),
                'last_synced_at' => Carbon::now(),
                'last_error' => null,
                'metadata' => $metadata + ['invoice' => $invoice],
            ],
        );
    }

    public function recordIncomingInvoice(array $invoice): SuperPdpInvoiceSync
    {
        $superPdpInvoiceId = (int) $invoice['id'];
        $companyId = $this->configuredCompanyId();

        if (! $companyId) {
            throw new RuntimeException('Set SUPERPDP_INVOICESHELF_COMPANY_ID before recording incoming invoices.');
        }

        $sync = SuperPdpInvoiceSync::query()->firstOrNew(['superpdp_invoice_id' => $superPdpInvoiceId]);
        $localStatus = in_array($sync->status, ['incoming_staged', 'imported', 'import_blocked'], true)
            ? $sync->status
            : 'received';

        $sync->forceFill([
            'company_id' => $sync->company_id ?: $companyId,
            'direction' => 'in',
            'external_id' => $sync->external_id ?: 'spdp-in-'.$superPdpInvoiceId,
            'status' => $localStatus,
            'remote_status' => $this->statusFromInvoice($invoice, null),
            'status_codes' => array_values(array_unique(array_merge(
                $sync->status_codes ?? [],
                $this->statusCodesFromInvoice($invoice),
            ))),
            'last_synced_at' => Carbon::now(),
            'last_error' => null,
            'metadata' => $this->mergeMetadata($sync->metadata ?? [], ['invoice' => $invoice]),
        ])->save();

        return $sync->fresh();
    }

    public function recordIncomingArtifacts(
        SuperPdpInvoiceSync $sync,
        array $invoiceEnvelope,
        string $jsonPath,
        string $jsonHash,
        string $pdfPath,
        string $pdfHash,
        array $summary,
    ): SuperPdpInvoiceSync {
        $sync->forceFill([
            'status' => 'incoming_staged',
            'last_error' => null,
            'processed_at' => Carbon::now(),
            'next_retry_at' => null,
            'metadata' => $this->mergeMetadata($sync->metadata ?? [], [
                'invoice' => $invoiceEnvelope,
                'incoming' => [
                    'summary' => $summary,
                    'staged_at' => Carbon::now()->toIso8601String(),
                    'artifacts' => [
                        'en16931' => ['path' => $jsonPath, 'hash' => $jsonHash],
                        'factur_x' => ['path' => $pdfPath, 'hash' => $pdfHash],
                    ],
                ],
            ]),
        ])->save();

        return $sync->fresh();
    }

    public function recordIncomingFailure(
        SuperPdpInvoiceSync $sync,
        string $message,
        ?Carbon $nextRetryAt = null,
        string $status = 'incoming_failed',
    ): SuperPdpInvoiceSync {
        $sync->forceFill([
            'status' => $status,
            'last_error' => $message,
            'next_retry_at' => $nextRetryAt,
            'metadata' => $this->mergeMetadata($sync->metadata ?? [], [
                'failure' => [
                    'source' => 'incoming-processing',
                    'message' => $message,
                    'failed_at' => Carbon::now()->toIso8601String(),
                ],
            ]),
        ])->save();

        return $sync->fresh();
    }

    public function recordIncomingImport(SuperPdpInvoiceSync $sync, Expense $expense): SuperPdpInvoiceSync
    {
        $sync->forceFill([
            'company_id' => $sync->company_id ?: (int) $expense->company_id,
            'expense_id' => (int) $expense->getKey(),
            'status' => 'imported',
            'last_error' => null,
            'processed_at' => Carbon::now(),
            'next_retry_at' => null,
            'metadata' => $this->mergeMetadata($sync->metadata ?? [], [
                'import' => [
                    'expense_id' => (int) $expense->getKey(),
                    'imported_at' => Carbon::now()->toIso8601String(),
                ],
            ]),
        ])->save();

        return $sync->fresh();
    }

    public function nextIncomingStartingAfterId(): ?int
    {
        $last = SuperPdpSyncCursor::query()
            ->where('name', 'incoming_invoices')
            ->value('last_seen_id');

        return $last ? (int) $last : null;
    }

    public function advanceIncomingCursor(?int $lastSeenId, array $metadata = []): void
    {
        if (! $lastSeenId) {
            return;
        }

        $cursor = SuperPdpSyncCursor::query()->firstOrNew(['name' => 'incoming_invoices']);
        $cursor->forceFill([
            'last_seen_id' => max((int) ($cursor->last_seen_id ?? 0), $lastSeenId),
            'metadata' => $this->mergeMetadata($cursor->metadata ?? [], $metadata),
        ])->save();
    }

    public function recordEvents(SuperPdpInvoiceSync $sync, array $eventList): int
    {
        $events = collect($eventList['data'] ?? [])->sortBy('id')->values()->all();
        $count = 0;
        $statusCodes = $sync->status_codes ?? [];
        $lastEventId = $sync->last_event_id;

        foreach ($events as $event) {
            if (empty($event['id'])) {
                continue;
            }

            $storedEvent = SuperPdpInvoiceEvent::query()->updateOrCreate(
                ['superpdp_event_id' => (int) $event['id']],
                [
                    'super_pdp_invoice_sync_id' => $sync->id,
                    'status_code' => $event['status_code'] ?? null,
                    'payload' => $event,
                    'occurred_at' => isset($event['created_at']) ? Carbon::parse($event['created_at']) : null,
                ],
            );

            if ($storedEvent->wasRecentlyCreated) {
                $count++;
            }
            $lastEventId = max((int) ($lastEventId ?? 0), (int) $event['id']);

            if (! empty($event['status_code'])) {
                $statusCodes[] = $event['status_code'];
            }
        }

        $statusCodes = array_values(array_unique(array_filter($statusCodes)));

        $sync->forceFill([
            'last_event_id' => $lastEventId,
            'last_synced_at' => Carbon::now(),
            'status_codes' => $statusCodes,
            'remote_status' => end($statusCodes) ?: $sync->remote_status,
        ])->save();

        return $count;
    }

    private function statusFromInvoice(array $invoice, ?string $fallback): ?string
    {
        $events = collect($invoice['events'] ?? [])->sortBy('id')->values()->all();
        $last = end($events);

        return $last['status_code'] ?? $fallback;
    }

    private function statusCodesFromInvoice(array $invoice): array
    {
        return collect($invoice['events'] ?? [])
            ->pluck('status_code')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function mergeMetadata(array $existing, array $metadata): array
    {
        return array_replace_recursive($existing, $metadata);
    }

    private function withoutMetadataKeys(array $metadata, array $keys): array
    {
        foreach ($keys as $key) {
            unset($metadata[$key]);
        }

        return $metadata;
    }

    private function configuredCompanyId(): ?int
    {
        $companyId = (int) (config('superpdp.invoiceshelf_company_id') ?: config('superpdp.incoming_company_id'));

        return $companyId > 0 ? $companyId : null;
    }
}
