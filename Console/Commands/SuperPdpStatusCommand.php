<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Modules\SuperPdp\Services\SuperPdpHealthService;

class SuperPdpStatusCommand extends Command
{
    protected $signature = 'superpdp:status {--remote : Include a read-only SUPER PDP connectivity check}';

    protected $description = 'Show redacted SUPER PDP configuration, queue, sync, and optional remote status.';

    public function handle(SuperPdpHealthService $healthService): int
    {
        $this->line(json_encode(
            $healthService->snapshot((bool) $this->option('remote')),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));

        return self::SUCCESS;
    }
}
