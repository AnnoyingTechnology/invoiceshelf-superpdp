<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpOutgoingSubmissionService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use RuntimeException;
use Throwable;

class SuperPdpSubmitOutgoingCommand extends Command
{
    protected $signature = 'superpdp:submit-outgoing
        {--sync-id=* : Restrict submission to one or more SUPER PDP sync row ids}
        {--invoice-id=* : Restrict submission to one or more InvoiceShelf invoice ids}
        {--limit=50 : Maximum ready sync rows to inspect when ids are not provided}
        {--dry-run : Verify local submission candidates without calling SUPER PDP}
        {--allow-api : Allow SUPER PDP API submission calls}
        {--allow-production : Allow submitting against a production SUPER PDP company}
        {--skip-events : Do not poll initial invoice events after submission}
        {--output-json : Print a machine-readable JSON report}';

    protected $description = 'Submit ready outgoing SUPER PDP artifacts without editing InvoiceShelf core.';

    public function handle(
        SuperPdpClient $client,
        SuperPdpAccountGuard $guard,
        SuperPdpOutgoingSubmissionService $submissionService,
        SuperPdpSyncRepository $syncRepository,
    ): int {
        $report = [
            'ready' => [],
            'submitted' => [],
            'failed' => [],
        ];

        try {
            $dryRun = (bool) $this->option('dry-run');

            if (! $dryRun && ! (bool) $this->option('allow-api')) {
                throw new RuntimeException('Submitting invoices calls SUPER PDP; pass --allow-api to run it intentionally.');
            }

            if (! $dryRun) {
                $guard->verifiedSession();
                $guard->company(allowProduction: (bool) $this->option('allow-production'));
            }

            foreach ($this->syncs() as $sync) {
                try {
                    $artifact = $submissionService->artifactFor($sync);
                    $readyEntry = [
                        'sync_id' => $sync->id,
                        'invoice_id' => $sync->invoice_id,
                        'external_id' => $sync->external_id,
                        'format' => $artifact['format'],
                        'artifact_path' => $artifact['path'],
                        'artifact_hash' => $artifact['hash'],
                        'mime_type' => $artifact['mime_type'],
                    ];

                    $report['ready'][] = $readyEntry;

                    if ($dryRun) {
                        continue;
                    }

                    $submitted = $submissionService->submit(
                        sync: $sync,
                        client: $client,
                        pollEvents: ! (bool) $this->option('skip-events'),
                    );

                    $report['submitted'][] = $readyEntry + [
                        'superpdp_invoice_id' => $submitted->superpdp_invoice_id,
                        'status' => $submitted->status,
                    ];
                } catch (Throwable $e) {
                    if (! $dryRun) {
                        $this->recordFailure($syncRepository, $sync, $e);
                    }

                    $report['failed'][] = [
                        'sync_id' => $sync->id,
                        'invoice_id' => $sync->invoice_id,
                        'external_id' => $sync->external_id,
                        'message' => $e->getMessage(),
                    ];
                }
            }

            $this->renderReport($report);

            return $report['failed'] === [] ? self::SUCCESS : self::FAILURE;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function syncs()
    {
        $query = SuperPdpInvoiceSync::query()
            ->where('direction', 'out')
            ->whereNull('superpdp_invoice_id')
            ->whereNull('submitted_at')
            ->orderBy('id');

        $syncIds = $this->integerOptions('sync-id');
        $invoiceIds = $this->integerOptions('invoice-id');

        if ($syncIds !== []) {
            $query->whereIn('id', $syncIds);
        } elseif ($invoiceIds !== []) {
            $query->whereIn('invoice_id', $invoiceIds);
        } else {
            $query
                ->whereIn('status', ['ready_to_submit', 'submission_failed'])
                ->limit($this->limit());
        }

        return $query->get();
    }

    private function recordFailure(SuperPdpSyncRepository $syncRepository, SuperPdpInvoiceSync $sync, Throwable $e): void
    {
        if ($sync->submitted_at || $sync->superpdp_invoice_id) {
            return;
        }

        $syncRepository->recordOutgoingFailure(
            sync: $sync,
            status: 'submission_failed',
            message: $e->getMessage(),
            metadata: [
                'source' => 'submit-outgoing',
                'invoice_id' => $sync->invoice_id,
                'external_id' => $sync->external_id,
            ],
        );
    }

    private function renderReport(array $report): void
    {
        if ((bool) $this->option('output-json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return;
        }

        $this->info('Ready outgoing sync rows: '.count($report['ready']));
        $this->info('Submitted outgoing sync rows: '.count($report['submitted']));
        $this->info('Failed outgoing sync rows: '.count($report['failed']));

        foreach ($report['submitted'] as $entry) {
            $this->line(sprintf(
                '  [%d] invoice=%s superpdp_invoice_id=%s status=%s',
                $entry['sync_id'],
                $entry['invoice_id'] ?: '<none>',
                $entry['superpdp_invoice_id'],
                $entry['status'],
            ));
        }

        foreach ($report['failed'] as $entry) {
            $this->error(sprintf(
                '  [%d] invoice=%s: %s',
                $entry['sync_id'],
                $entry['invoice_id'] ?: '<none>',
                $entry['message'],
            ));
        }
    }

    private function integerOptions(string $name): array
    {
        return collect($this->option($name))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values()
            ->all();
    }

    private function limit(): int
    {
        return min(max((int) $this->option('limit'), 1), 1000);
    }
}
