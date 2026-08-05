<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Modules\SuperPdp\Services\SuperPdpAccountGuard;
use Modules\SuperPdp\Services\SuperPdpIncomingPollService;
use Modules\SuperPdp\Services\SuperPdpSyncRepository;
use Throwable;

class SuperPdpPollIncomingCommand extends Command
{
    protected $signature = 'superpdp:poll-incoming
        {--limit= : Maximum invoices to fetch, 1-1000}
        {--starting-after-id= : Override pagination starting_after_id}
        {--dry-run : List incoming invoices without writing sync rows}
        {--allow-production : Allow running against a production SUPER PDP company}';

    protected $description = 'Poll incoming SUPER PDP invoices and record local sync rows.';

    public function handle(
        SuperPdpAccountGuard $guard,
        SuperPdpIncomingPollService $pollService,
        SuperPdpSyncRepository $syncRepository,
    ): int {
        try {
            $guard->verifiedSession();
            $guard->company(allowProduction: (bool) $this->option('allow-production'));

            $startingAfterId = $this->option('starting-after-id') !== null
                ? (int) $this->option('starting-after-id')
                : $syncRepository->nextIncomingStartingAfterId();

            $result = $pollService->poll(
                limit: $this->limit(),
                startingAfterId: $startingAfterId,
                record: ! (bool) $this->option('dry-run'),
            );

            if ((bool) $this->option('dry-run')) {
                $this->line(json_encode([
                    'count' => count($result['invoices']),
                    'ids' => collect($result['invoices'])->pluck('id')->values()->all(),
                    'last_seen_id' => $result['last_seen_id'],
                    'has_after' => $result['has_after'],
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }

            $this->info('Incoming invoices recorded: '.count($result['invoices']));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function limit(): int
    {
        $limit = $this->option('limit') !== null
            ? (int) $this->option('limit')
            : (int) config('superpdp.poll_limit', 100);

        return min(max($limit, 1), 1000);
    }
}
