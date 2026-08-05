<?php

namespace Modules\SuperPdp\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Jobs\PollIncomingInvoicesJob;
use Modules\SuperPdp\Jobs\PollInvoiceEventsJob;
use Modules\SuperPdp\Jobs\PrepareOutgoingInvoiceJob;
use Modules\SuperPdp\Jobs\ProcessIncomingInvoiceJob;
use Modules\SuperPdp\Jobs\SubmitOutgoingInvoiceJob;
use RuntimeException;
use Throwable;

class SuperPdpRunCommand extends Command
{
    protected $signature = 'superpdp:run
        {--inline : Run jobs synchronously for controlled diagnostics}
        {--allow-production : Permit a production account only when configuration also allows production automation}';

    protected $description = 'Dispatch one guarded SUPER PDP automation cycle.';

    public function handle(): int
    {
        try {
            $this->assertEnabled();
            $allowProduction = $this->allowProduction();
            $invoiceIds = $this->outgoingInvoiceIds();
            $submissionIds = config('superpdp.auto_submit') ? $this->submissionSyncIds() : [];
            $incomingIds = $this->incomingProcessingSyncIds();

            foreach ($invoiceIds as $invoiceId) {
                $job = new PrepareOutgoingInvoiceJob($invoiceId, $allowProduction);
                $this->dispatch($job);
            }

            foreach ($submissionIds as $syncId) {
                $job = new SubmitOutgoingInvoiceJob($syncId, $allowProduction);
                $this->dispatch($job);
            }

            foreach ($incomingIds as $syncId) {
                $this->dispatch(new ProcessIncomingInvoiceJob($syncId, $allowProduction));
            }

            $this->dispatch(new PollIncomingInvoicesJob($allowProduction));
            $this->dispatch(new PollInvoiceEventsJob($allowProduction));

            $this->line(json_encode([
                'outgoing_preparation_jobs' => count($invoiceIds),
                'outgoing_submission_jobs' => count($submissionIds),
                'incoming_processing_jobs' => count($incomingIds),
                'incoming_poll_jobs' => 1,
                'event_poll_jobs' => 1,
                'inline' => (bool) $this->option('inline'),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function assertEnabled(): void
    {
        if (! config('superpdp.enabled')) {
            throw new RuntimeException('SUPER PDP is disabled. Set SUPERPDP_ENABLED=true before running automation.');
        }

        if (! config('superpdp.automation_enabled')) {
            throw new RuntimeException('SUPER PDP automation is disabled. Set SUPERPDP_AUTOMATION_ENABLED=true first.');
        }
    }

    private function allowProduction(): bool
    {
        $requested = (bool) $this->option('allow-production');

        if ($requested && ! config('superpdp.allow_production_automation')) {
            throw new RuntimeException('Production automation also requires SUPERPDP_ALLOW_PRODUCTION_AUTOMATION=true.');
        }

        return $requested;
    }

    private function outgoingInvoiceIds(): array
    {
        $limit = min(max((int) config('superpdp.outgoing_limit', 50), 1), 1000);
        $syncs = SuperPdpInvoiceSync::query()
            ->where('direction', 'out')
            ->whereNotNull('invoice_id')
            ->get()
            ->keyBy('invoice_id');

        return Invoice::query()
            ->whereIn('status', [Invoice::STATUS_SENT, Invoice::STATUS_VIEWED, Invoice::STATUS_COMPLETED])
            ->orderBy('id')
            ->get(['id', 'updated_at'])
            ->filter(function (Invoice $invoice) use ($syncs): bool {
                $sync = $syncs->get($invoice->id);

                if (! $sync) {
                    return true;
                }

                if ($sync->submitted_at || $sync->superpdp_invoice_id) {
                    return false;
                }

                if ($sync->status === 'conversion_failed') {
                    return ! $sync->next_retry_at || $sync->next_retry_at->isPast();
                }

                if (in_array($sync->status, ['mapping_failed', 'validation_failed'], true)) {
                    return $invoice->updated_at && $invoice->updated_at->greaterThan($sync->updated_at);
                }

                return false;
            })
            ->take($limit)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function submissionSyncIds(): array
    {
        $limit = min(max((int) config('superpdp.outgoing_limit', 50), 1), 1000);

        return SuperPdpInvoiceSync::query()
            ->where('direction', 'out')
            ->whereNull('superpdp_invoice_id')
            ->whereNull('submitted_at')
            ->where(function ($query) {
                $query->where('status', 'ready_to_submit')
                    ->orWhere(function ($query) {
                        $query->where('status', 'submission_failed')
                            ->where(function ($query) {
                                $query->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now());
                            });
                    });
            })
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function incomingProcessingSyncIds(): array
    {
        $limit = min(max((int) config('superpdp.poll_limit', 100), 1), 1000);

        return SuperPdpInvoiceSync::query()
            ->where('direction', 'in')
            ->whereNull('expense_id')
            ->where(function ($query) {
                $query->where('status', 'received')
                    ->orWhere(function ($query) {
                        $query->where('status', 'incoming_failed')
                            ->where(function ($query) {
                                $query->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now());
                            });
                    });

                if (config('superpdp.incoming_auto_import')) {
                    $query->orWhere('status', 'incoming_staged')
                        ->orWhere(function ($query) {
                            $query->where('status', 'import_blocked')
                                ->where(function ($query) {
                                    $query->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now());
                                });
                        });
                }
            })
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function dispatch(object $job): void
    {
        if ((bool) $this->option('inline')) {
            dispatch_sync($job);

            return;
        }

        dispatch($job);
    }
}
