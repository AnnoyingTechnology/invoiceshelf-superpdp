<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpImportBlockedException;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpIncomingExpenseImporter;
use Modules\SuperPdp\Services\SuperPdpIncomingInvoiceService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Throwable;

class SuperPdpProcessIncomingCommand extends Command
{
    protected $signature = 'superpdp:process-incoming
        {--sync-id=* : Restrict processing to SUPER PDP sync row ids}
        {--limit=50 : Maximum incoming rows to process}
        {--import-expense : Create a configured InvoiceShelf Expense after staging}
        {--allow-api : Allow SUPER PDP download calls}
        {--allow-production : Allow processing against a production SUPER PDP company}';

    protected $description = 'Stage incoming invoice artifacts and optionally import them as InvoiceShelf expenses.';

    public function handle(
        SuperPdpAccountGuard $guard,
        SuperPdpIncomingInvoiceService $incomingService,
        SuperPdpIncomingExpenseImporter $importer,
        SuperPdpSyncRepository $syncRepository,
    ): int {
        if (! (bool) $this->option('allow-api')) {
            $this->error('Processing incoming invoices calls SUPER PDP; pass --allow-api intentionally.');

            return self::FAILURE;
        }

        try {
            $guard->verifiedSession();
            $guard->company(allowProduction: (bool) $this->option('allow-production'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $processed = 0;
        $failed = 0;

        foreach ($this->syncs() as $sync) {
            try {
                $sync = $incomingService->stage($sync);

                if ((bool) $this->option('import-expense')) {
                    $sync = $importer->import($sync);
                }

                $processed++;
                $this->line(sprintf(
                    '[%d] remote=%d status=%s expense=%s',
                    $sync->id,
                    $sync->superpdp_invoice_id,
                    $sync->status,
                    $sync->expense_id ?: '<none>',
                ));
            } catch (SuperPdpImportBlockedException $e) {
                $failed++;
                $syncRepository->recordIncomingFailure($sync, $e->getMessage(), status: 'import_blocked');
                $this->warn('['.$sync->id.'] '.$e->getMessage());
            } catch (Throwable $e) {
                $failed++;
                $syncRepository->recordIncomingFailure($sync, $e->getMessage(), now()->addMinutes(15));
                $this->error('['.$sync->id.'] '.$e->getMessage());
            }
        }

        $this->info('Incoming rows processed: '.$processed);
        $this->info('Incoming rows failed: '.$failed);

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function syncs()
    {
        $query = SuperPdpInvoiceSync::query()
            ->where('direction', 'in')
            ->whereNull('expense_id')
            ->orderBy('id');
        $ids = collect($this->option('sync-id'))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values();

        if ($ids->isNotEmpty()) {
            $query->whereIn('id', $ids);
        } else {
            $query->whereIn('status', ['received', 'incoming_failed', 'incoming_staged', 'import_blocked'])
                ->limit(min(max((int) $this->option('limit'), 1), 1000));
        }

        return $query->get();
    }
}
