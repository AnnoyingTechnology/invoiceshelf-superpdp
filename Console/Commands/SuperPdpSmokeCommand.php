<?php

namespace Modules\SuperPdp\Console\Commands;

use Illuminate\Console\Command;
use Modules\SuperPdp\Services\SuperPdpClient;

class SuperPdpSmokeCommand extends Command
{
    protected $signature = 'superpdp:smoke {--validate= : Optional invoice file path to validate}';

    protected $description = 'Check SUPER PDP credentials, session, company, and optionally validate a file.';

    public function handle(SuperPdpClient $client): int
    {
        $this->info('SUPER PDP session');
        $this->line(json_encode($client->getCurrentSession(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->info('SUPER PDP company');
        $this->line(json_encode($client->getCurrentCompany(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if ($path = $this->option('validate')) {
            $this->info('Validation report');
            $this->line(json_encode($client->validateInvoiceFile($path), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        return self::SUCCESS;
    }
}
