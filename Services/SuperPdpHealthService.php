<?php

namespace Modules\SuperPdp\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Entities\SuperPdpSyncCursor;
use Throwable;

class SuperPdpHealthService
{
    public function __construct(private readonly SuperPdpClient $client) {}

    public function snapshot(bool $includeRemote = false): array
    {
        $credentialsConfigured = (bool) (
            config('superpdp.access_token')
            || (config('superpdp.client_id') && config('superpdp.client_secret'))
        );
        $payload = [
            'configuration' => [
                'enabled' => (bool) config('superpdp.enabled'),
                'automation_enabled' => (bool) config('superpdp.automation_enabled'),
                'auto_submit' => (bool) config('superpdp.auto_submit'),
                'incoming_auto_import' => (bool) config('superpdp.incoming_auto_import'),
                'production_automation_allowed' => (bool) config('superpdp.allow_production_automation'),
                'credentials_configured' => $credentialsConfigured,
                'base_url' => config('superpdp.base_url'),
                'queue' => config('superpdp.queue'),
                'schedule' => config('superpdp.schedule'),
                'outgoing_format' => config('superpdp.outgoing_format'),
            ],
            'local' => $this->localState(),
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
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $payload;
    }

    private function localState(): array
    {
        if (! Schema::hasTable('super_pdp_invoice_syncs')) {
            return ['migrated' => false];
        }

        $byDirection = SuperPdpInvoiceSync::query()
            ->select('direction', DB::raw('count(*) as total'))
            ->groupBy('direction')
            ->pluck('total', 'direction')
            ->map(fn ($count) => (int) $count)
            ->all();
        $byStatus = SuperPdpInvoiceSync::query()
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
            'failures' => (int) SuperPdpInvoiceSync::query()->whereNotNull('last_error')->count(),
            'queue_depth' => $queueDepth,
            'failed_queue_jobs' => $failedQueueJobs,
            'last_synced_at' => SuperPdpInvoiceSync::query()->max('last_synced_at'),
            'incoming_cursor' => $cursor ? [
                'last_seen_id' => $cursor->last_seen_id ? (int) $cursor->last_seen_id : null,
                'updated_at' => $cursor->updated_at?->toIso8601String(),
            ] : null,
        ];
    }
}
