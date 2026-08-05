<?php

namespace Modules\SuperPdp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;

class PollInvoiceEventsJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 900;

    public array $backoff = [60, 300, 900];

    public function __construct(public readonly bool $allowProduction = false)
    {
        $this->onQueue((string) config('superpdp.queue', 'superpdp'));
    }

    public function uniqueId(): string
    {
        return 'poll-events';
    }

    public function handle(
        SuperPdpAccountGuard $guard,
        SuperPdpClient $client,
        SuperPdpSyncRepository $syncRepository,
    ): void {
        if (! config('superpdp.enabled') || ! config('superpdp.automation_enabled')) {
            return;
        }

        $guard->verifiedSession();
        $guard->company(allowProduction: $this->allowProduction);
        $limit = min(max((int) config('superpdp.poll_limit', 100), 1), 1000);

        $syncs = SuperPdpInvoiceSync::query()
            ->whereNotNull('superpdp_invoice_id')
            ->orderByRaw('last_synced_at IS NOT NULL')
            ->orderBy('last_synced_at')
            ->limit($limit)
            ->get();

        foreach ($syncs as $sync) {
            $events = $client->listInvoiceEvents(
                invoiceId: (int) $sync->superpdp_invoice_id,
                startingAfterId: $sync->last_event_id ? (int) $sync->last_event_id : null,
            );
            $syncRepository->recordEvents($sync, $events);
        }
    }
}
