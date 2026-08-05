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
use Modules\SuperPdp\Services\SuperPdpOutgoingSubmissionService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Throwable;

class SubmitOutgoingInvoiceJob implements ShouldBeUnique, ShouldQueue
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
        return 'submit-outgoing-'.$this->syncId;
    }

    public function handle(
        SuperPdpAccountGuard $guard,
        SuperPdpClient $client,
        SuperPdpOutgoingSubmissionService $submissionService,
        SuperPdpSyncRepository $syncRepository,
    ): void {
        if (! config('superpdp.enabled') || ! config('superpdp.automation_enabled') || ! config('superpdp.auto_submit')) {
            return;
        }

        $sync = SuperPdpInvoiceSync::query()->find($this->syncId);

        if (! $sync || $sync->submitted_at || $sync->superpdp_invoice_id) {
            return;
        }

        try {
            $guard->verifiedSession();
            $guard->company(allowProduction: $this->allowProduction);
            $syncRepository->markProcessingStarted($sync);
            $submitted = $submissionService->submit($sync->fresh(), $client);
            $syncRepository->markProcessingCompleted($submitted);
        } catch (Throwable $e) {
            $sync = $sync->fresh();

            if (! $sync->submitted_at && ! $sync->superpdp_invoice_id) {
                $syncRepository->recordOutgoingFailure(
                    sync: $sync,
                    status: 'submission_failed',
                    message: $e->getMessage(),
                    metadata: ['source' => 'automation'],
                    nextRetryAt: now()->addMinutes(15),
                );
            }

            throw $e;
        }
    }
}
