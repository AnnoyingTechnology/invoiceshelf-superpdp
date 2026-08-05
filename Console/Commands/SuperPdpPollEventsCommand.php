<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Throwable;

class SuperPdpPollEventsCommand extends Command
{
    protected $signature = 'superpdp:poll-events
        {--direction=all : in, out, or all}
        {--limit=50 : Maximum local sync rows to process}
        {--allow-production : Allow running against a production SUPER PDP company}';

    protected $description = 'Poll SUPER PDP invoice events for known local sync rows.';

    public function handle(
        SuperPdpClient $client,
        SuperPdpAccountGuard $guard,
        SuperPdpSyncRepository $syncRepository,
    ): int {
        try {
            $guard->verifiedSession();
            $guard->company(allowProduction: (bool) $this->option('allow-production'));

            $query = SuperPdpInvoiceSync::query()
                ->whereNotNull('superpdp_invoice_id')
                ->orderBy('last_synced_at')
                ->limit($this->limit());

            $direction = (string) $this->option('direction');

            if (in_array($direction, ['in', 'out'], true)) {
                $query->where('direction', $direction);
            }

            $totalEvents = 0;
            $syncs = $query->get();

            foreach ($syncs as $sync) {
                $events = $client->listInvoiceEvents(
                    invoiceId: (int) $sync->superpdp_invoice_id,
                    startingAfterId: $sync->last_event_id ? (int) $sync->last_event_id : null,
                );

                $totalEvents += $syncRepository->recordEvents($sync, $events);
            }

            $this->info('Sync rows processed: '.$syncs->count());
            $this->info('Events recorded: '.$totalEvents);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function limit(): int
    {
        return min(max((int) $this->option('limit'), 1), 1000);
    }
}
