<?php

namespace Modules\SuperPdp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpIncomingPollService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;

class PollIncomingInvoicesJob implements ShouldBeUnique, ShouldQueue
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
        return 'poll-incoming';
    }

    public function handle(
        SuperPdpAccountGuard $guard,
        SuperPdpIncomingPollService $pollService,
        SuperPdpSyncRepository $syncRepository,
    ): void {
        if (! config('superpdp.enabled') || ! config('superpdp.automation_enabled')) {
            return;
        }

        $guard->verifiedSession();
        $guard->company(allowProduction: $this->allowProduction);
        $result = $pollService->poll(
            limit: (int) config('superpdp.poll_limit', 100),
            startingAfterId: $syncRepository->nextIncomingStartingAfterId(),
        );

        foreach ($result['sync_ids'] as $syncId) {
            ProcessIncomingInvoiceJob::dispatch((int) $syncId, $this->allowProduction);
        }
    }
}
