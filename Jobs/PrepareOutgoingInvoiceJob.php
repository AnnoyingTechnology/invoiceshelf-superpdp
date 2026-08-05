<?php

namespace Modules\SuperPdp\Jobs;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\SuperPdp\Exceptions\SuperPdpMappingException;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpOutgoingPreparationService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Throwable;

class PrepareOutgoingInvoiceJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly int $invoiceId,
        public readonly bool $allowProduction = false,
    ) {
        $this->onQueue((string) config('superpdp.queue', 'superpdp'));
    }

    public function uniqueId(): string
    {
        return 'prepare-outgoing-'.$this->invoiceId;
    }

    public function handle(
        SuperPdpAccountGuard $guard,
        SuperPdpOutgoingPreparationService $preparationService,
        SuperPdpSyncRepository $syncRepository,
    ): void {
        if (! config('superpdp.enabled') || ! config('superpdp.automation_enabled')) {
            return;
        }

        $invoice = Invoice::query()->find($this->invoiceId);

        if (! $invoice || ! in_array($invoice->status, [Invoice::STATUS_SENT, Invoice::STATUS_VIEWED, Invoice::STATUS_COMPLETED], true)) {
            return;
        }

        $existing = $invoice->id
            ? \Modules\SuperPdp\Entities\SuperPdpInvoiceSync::query()
                ->where('direction', 'out')
                ->where('invoice_id', $invoice->id)
                ->first()
            : null;

        if ($existing && ($existing->submitted_at || $existing->superpdp_invoice_id)) {
            return;
        }

        try {
            $guard->verifiedSession();
            $guard->company(allowProduction: $this->allowProduction);
            $sync = $preparationService->prepare($invoice, (string) config('superpdp.outgoing_format', 'cii'));

            if ($sync->status === 'ready_to_submit' && config('superpdp.auto_submit')) {
                SubmitOutgoingInvoiceJob::dispatch((int) $sync->id, $this->allowProduction);
            }
        } catch (SuperPdpMappingException $e) {
            $syncRepository->recordOutgoingPreparationFailure(
                invoice: $invoice,
                externalId: $preparationService->externalId($invoice),
                status: 'mapping_failed',
                message: $e->getMessage(),
                metadata: [
                    'source' => 'automation',
                    'issues' => $e->issues(),
                    'invoice_updated_at' => $invoice->updated_at?->toIso8601String(),
                ],
            );
        } catch (Throwable $e) {
            $sync = \Modules\SuperPdp\Entities\SuperPdpInvoiceSync::query()
                ->where('direction', 'out')
                ->where('invoice_id', $invoice->id)
                ->first();

            if ($sync && ! $sync->submitted_at && ! $sync->superpdp_invoice_id) {
                $syncRepository->recordOutgoingFailure(
                    sync: $sync,
                    status: 'conversion_failed',
                    message: $e->getMessage(),
                    metadata: ['source' => 'automation'],
                    nextRetryAt: now()->addMinutes(15),
                );
            }

            throw $e;
        }
    }
}
