<?php

namespace Modules\SuperPdp\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Entities\SuperPdpSyncCursor;
use Modules\SuperPdp\Exceptions\SuperPdpHttpException;
use Throwable;

class SuperPdpHealthService
{
    public function __construct(private readonly SuperPdpClient $client) {}

    public function snapshot(bool $includeRemote = false, ?int $companyId = null): array
    {
        $credentialsConfigured = (bool) (
            config('superpdp.access_token')
            || (config('superpdp.client_id') && config('superpdp.client_secret'))
        );
        $configuredCompanyId = (int) config('superpdp.invoiceshelf_company_id');
        $payload = [
            'configuration' => [
                'enabled' => (bool) config('superpdp.enabled'),
                'automation_enabled' => (bool) config('superpdp.automation_enabled'),
                'auto_submit' => (bool) config('superpdp.auto_submit'),
                'incoming_auto_import' => (bool) config('superpdp.incoming_auto_import'),
                'production_automation_allowed' => (bool) config('superpdp.allow_production_automation'),
                'credentials_configured' => $credentialsConfigured,
                'invoiceshelf_company_configured' => $configuredCompanyId > 0,
                'selected_company_matches_configuration' => $companyId
                    ? $configuredCompanyId > 0 && $configuredCompanyId === $companyId
                    : null,
                'base_url' => config('superpdp.base_url'),
                'queue' => config('superpdp.queue'),
                'outgoing_format' => config('superpdp.outgoing_format'),
                'business_process_type' => config('superpdp.business_process_type'),
                'french_legal_notes_configured' => collect([
                    config('superpdp.recovery_costs_note'),
                    config('superpdp.late_payment_penalties_note'),
                    config('superpdp.early_payment_discount_note'),
                ])->every(fn ($note) => trim((string) $note) !== ''),
            ],
            'local' => $this->localState($companyId),
        ];

        if ($includeRemote && $credentialsConfigured) {
            try {
                $session = $this->client->getCurrentSession();
                $company = $this->client->getCurrentCompany();
                $payload['remote'] = [
                    'reachable' => true,
                    'company_verification_status' => $session['company_verification_status'] ?? null,
                    'company' => [
                        'id' => $company['id'] ?? null,
                        'env' => $company['env'] ?? null,
                        'formal_name' => $company['formal_name'] ?? null,
                        'number_scheme' => $company['number_scheme'] ?? null,
                        'number' => $company['number'] ?? null,
                        'vat_regime' => $company['vat_regime'] ?? null,
                        'has_vat_on_debits' => $company['has_vat_on_debits'] ?? null,
                    ],
                ];
            } catch (Throwable $e) {
                $payload['remote'] = [
                    'reachable' => false,
                    'error' => $e instanceof SuperPdpHttpException
                        ? 'SUPER PDP returned HTTP '.$e->status.'.'
                        : 'The remote connectivity check failed.',
                ];
            }
        }

        return $payload;
    }

    private function localState(?int $companyId): array
    {
        if (! Schema::hasTable('super_pdp_invoice_syncs')) {
            return ['migrated' => false];
        }

        if ($companyId && ! Schema::hasColumn('super_pdp_invoice_syncs', 'company_id')) {
            return ['migrated' => false];
        }

        $syncs = SuperPdpInvoiceSync::query();

        if ($companyId) {
            $syncs->where('company_id', $companyId);
        }

        $byDirection = (clone $syncs)
            ->select('direction', DB::raw('count(*) as total'))
            ->groupBy('direction')
            ->pluck('total', 'direction')
            ->map(fn ($count) => (int) $count)
            ->all();
        $byStatus = (clone $syncs)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();
        $queueDepth = Schema::hasTable('jobs')
            ? (int) DB::table('jobs')->where('queue', config('superpdp.queue'))->count()
            : null;
        $failedQueueJobs = Schema::hasTable('failed_jobs')
            ? (int) DB::table('failed_jobs')->where('queue', config('superpdp.queue'))->count()
            : null;
        $cursor = Schema::hasTable('super_pdp_sync_cursors')
            ? SuperPdpSyncCursor::query()->where('name', 'incoming_invoices')->first()
            : null;

        return [
            'migrated' => true,
            'sync_rows' => array_sum($byDirection),
            'by_direction' => $byDirection,
            'by_status' => $byStatus,
            'failures' => (int) (clone $syncs)->whereNotNull('last_error')->count(),
            'queue_depth' => $queueDepth,
            'failed_queue_jobs' => $failedQueueJobs,
            'last_synced_at' => (clone $syncs)->max('last_synced_at'),
            'incoming_cursor' => $cursor ? [
                'last_seen_id' => $cursor->last_seen_id ? (int) $cursor->last_seen_id : null,
                'updated_at' => $cursor->updated_at?->toIso8601String(),
            ] : null,
        ];
    }
}
