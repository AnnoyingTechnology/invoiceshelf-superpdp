<?php

namespace Modules\SuperPdp\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;

class SuperPdpDashboardService
{
    public function __construct(private readonly SuperPdpHealthService $healthService) {}

    public function snapshot(
        int $companyId,
        bool $includeRemote = false,
        ?string $direction = null,
        ?string $status = null,
        int $limit = 50,
    ): array {
        $limit = min(max($limit, 1), 100);
        $health = $this->healthService->snapshot($includeRemote, $companyId);

        return [
            'company' => $this->company($companyId),
            'health' => $health,
            'activity' => $this->activity($companyId, $direction, $status, $limit),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function company(int $companyId): array
    {
        $company = Company::query()->find($companyId);

        return [
            'id' => $companyId,
            'name' => $company?->name,
        ];
    }

    private function activity(int $companyId, ?string $direction, ?string $status, int $limit): array
    {
        if (
            ! Schema::hasTable('super_pdp_invoice_syncs')
            || ! Schema::hasColumn('super_pdp_invoice_syncs', 'company_id')
        ) {
            return ['total' => 0, 'rows' => []];
        }

        $query = SuperPdpInvoiceSync::query()->where('company_id', $companyId);

        if (in_array($direction, ['in', 'out'], true)) {
            $query->where('direction', $direction);
        }

        if ($status === 'failed') {
            $query->whereNotNull('last_error');
        } elseif ($status) {
            $query->where('status', $status);
        }

        $total = (clone $query)->count();
        $rows = $query
            ->latest('updated_at')
            ->limit($limit)
            ->get()
            ->map(fn (SuperPdpInvoiceSync $sync) => [
                'id' => (int) $sync->id,
                'direction' => $sync->direction,
                'invoice_id' => $sync->invoice_id ? (int) $sync->invoice_id : null,
                'expense_id' => $sync->expense_id ? (int) $sync->expense_id : null,
                'superpdp_invoice_id' => $sync->superpdp_invoice_id ? (int) $sync->superpdp_invoice_id : null,
                'status' => $sync->status,
                'remote_status' => $sync->remote_status,
                'last_error' => $sync->last_error ? Str::limit($sync->last_error, 500) : null,
                'submitted_at' => $sync->submitted_at?->toIso8601String(),
                'last_synced_at' => $sync->last_synced_at?->toIso8601String(),
                'updated_at' => $sync->updated_at?->toIso8601String(),
            ])
            ->all();

        return ['total' => $total, 'rows' => $rows];
    }
}
