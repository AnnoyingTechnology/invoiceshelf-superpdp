<?php

namespace Modules\SuperPdp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpImportBlockedException;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpIncomingExpenseImporter;
use Modules\SuperPdp\Services\SuperPdpIncomingInvoiceService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Throwable;

class ProcessIncomingInvoiceJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly int $syncId,
        public readonly bool $allowProduction = false,
    ) {
        $this->onQueue((string) config('superpdp.queue', 'superpdp'));
    }

    public function uniqueId(): string
    {
        return 'process-incoming-'.$this->syncId;
    }

    public function handle(
        SuperPdpAccountGuard $guard,
        SuperPdpIncomingInvoiceService $incomingService,
        SuperPdpIncomingExpenseImporter $importer,
        SuperPdpSyncRepository $syncRepository,
    ): void {
        if (! config('superpdp.enabled') || ! config('superpdp.automation_enabled')) {
            return;
        }

        $sync = SuperPdpInvoiceSync::query()->find($this->syncId);

        if (! $sync || $sync->direction !== 'in' || $sync->expense_id) {
            return;
        }

        try {
            $guard->verifiedSession();
            $guard->company(allowProduction: $this->allowProduction);
            $sync = $incomingService->stage($sync);

            if (config('superpdp.incoming_auto_import')) {
                $importer->import($sync);
            }
        } catch (SuperPdpImportBlockedException $e) {
            $syncRepository->recordIncomingFailure($sync->fresh(), $e->getMessage(), now()->addHour(), 'import_blocked');
        } catch (Throwable $e) {
            $syncRepository->recordIncomingFailure($sync->fresh(), $e->getMessage(), now()->addMinutes(15));

            throw $e;
        }
    }
}
