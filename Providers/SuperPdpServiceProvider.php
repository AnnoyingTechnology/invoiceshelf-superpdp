<?php

namespace Modules\SuperPdp\Providers;

use App\Services\Module\ModuleFacade;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\SuperPdp\Console\Commands\SuperPdpDownloadInvoiceCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpPollEventsCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpPollIncomingCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpPrepareOutgoingCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpProcessIncomingCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpRunCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpSandboxCycleCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpSmokeCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpStatusCommand;
use Modules\SuperPdp\Console\Commands\SuperPdpSubmitOutgoingCommand;
use Modules\SuperPdp\Services\SuperPdpClient;

class SuperPdpServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'superpdp');

        $this->app->singleton(SuperPdpClient::class, function ($app) {
            return new SuperPdpClient($app['config']->get('superpdp'));
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        ModuleFacade::script('superpdp', __DIR__.'/../Resources/dist/superpdp.js');
        ModuleFacade::style('superpdp', __DIR__.'/../Resources/dist/superpdp.css');
        $this->app->booted(fn () => $this->registerSettingsMenu());

        if ($this->app->runningInConsole()) {
            $this->commands([
                SuperPdpDownloadInvoiceCommand::class,
                SuperPdpPollEventsCommand::class,
                SuperPdpPollIncomingCommand::class,
                SuperPdpPrepareOutgoingCommand::class,
                SuperPdpProcessIncomingCommand::class,
                SuperPdpRunCommand::class,
                SuperPdpStatusCommand::class,
                SuperPdpSandboxCycleCommand::class,
                SuperPdpSmokeCommand::class,
                SuperPdpSubmitOutgoingCommand::class,
            ]);

            if (config('superpdp.enabled') && config('superpdp.automation_enabled')) {
                $command = 'superpdp:run';

                if (config('superpdp.allow_production_automation')) {
                    $command .= ' --allow-production';
                }

                Schedule::command($command)
                    ->everyFiveMinutes()
                    ->withoutOverlapping(10);
            }
        }
    }

    private function registerSettingsMenu(): void
    {
        $menu = \Menu::get('setting_menu');

        if (! $menu) {
            return;
        }

        $menu->add('superpdp.navigation', '/admin/settings/superpdp')
            ->data('icon', 'CloudIcon')
            ->data('name', 'SUPER PDP')
            ->data('owner_only', true)
            ->data('ability', '')
            ->data('model', '')
            ->data('group', '');
    }
}
