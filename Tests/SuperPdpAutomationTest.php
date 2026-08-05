<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\SuperPdp\Jobs\PollIncomingInvoicesJob;
use Modules\SuperPdp\Jobs\PollInvoiceEventsJob;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpHealthService;

function releaseAutomationTestLocks(): void
{
    foreach ([new PollIncomingInvoicesJob, new PollInvoiceEventsJob] as $job) {
        Cache::lock('laravel_unique_job:'.get_class($job).':'.$job->uniqueId())->forceRelease();
    }
}

return [
    'automation cycle dispatches guarded polling jobs without making API calls inline' => function (): void {
        $previous = [
            'enabled' => config('superpdp.enabled'),
            'automation' => config('superpdp.automation_enabled'),
            'auto_submit' => config('superpdp.auto_submit'),
        ];
        config([
            'superpdp.enabled' => true,
            'superpdp.automation_enabled' => true,
            'superpdp.auto_submit' => false,
        ]);
        releaseAutomationTestLocks();

        try {
            withRolledBackDatabase(function (): void {
                $exit = Artisan::call('superpdp:run');
                $jobs = DB::table('jobs')->pluck('payload')
                    ->map(fn (string $payload) => json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['displayName'] ?? null);

                assertSameValue(0, $exit, 'Enabled automation cycle should dispatch successfully.');
                assertSameValue(1, $jobs->filter(fn ($name) => $name === PollIncomingInvoicesJob::class)->count(), 'Automation should dispatch one incoming poll job.');
                assertSameValue(1, $jobs->filter(fn ($name) => $name === PollInvoiceEventsJob::class)->count(), 'Automation should dispatch one event poll job.');
                assertTrue(str_contains(Artisan::output(), '"incoming_poll_jobs": 1'), 'Automation report should expose dispatched polling work.');
            });
        } finally {
            releaseAutomationTestLocks();
            config([
                'superpdp.enabled' => $previous['enabled'],
                'superpdp.automation_enabled' => $previous['automation'],
                'superpdp.auto_submit' => $previous['auto_submit'],
            ]);
        }
    },

    'production automation requires both command intent and persistent configuration' => function (): void {
        $previous = [
            'enabled' => config('superpdp.enabled'),
            'automation' => config('superpdp.automation_enabled'),
            'allow_production' => config('superpdp.allow_production_automation'),
        ];
        config([
            'superpdp.enabled' => true,
            'superpdp.automation_enabled' => true,
            'superpdp.allow_production_automation' => false,
        ]);

        try {
            $exit = Artisan::call('superpdp:run', ['--allow-production' => true]);

            assertSameValue(1, $exit, 'Production automation should fail unless persistent configuration also allows it.');
            assertTrue(str_contains(Artisan::output(), 'SUPERPDP_ALLOW_PRODUCTION_AUTOMATION'), 'Production gate should be actionable.');
        } finally {
            config([
                'superpdp.enabled' => $previous['enabled'],
                'superpdp.automation_enabled' => $previous['automation'],
                'superpdp.allow_production_automation' => $previous['allow_production'],
            ]);
        }
    },

    'health snapshot never exposes configured OAuth credential values' => function (): void {
        $previous = [
            'id' => config('superpdp.client_id'),
            'secret' => config('superpdp.client_secret'),
        ];
        config([
            'superpdp.client_id' => 'sentinel-client-id',
            'superpdp.client_secret' => 'sentinel-client-secret',
        ]);

        try {
            $snapshot = (new SuperPdpHealthService(app(SuperPdpClient::class)))->snapshot(false);
            $encoded = json_encode($snapshot, JSON_THROW_ON_ERROR);

            assertSameValue(true, $snapshot['configuration']['credentials_configured'], 'Health should report credential presence.');
            assertTrue(! str_contains($encoded, 'sentinel-client-id'), 'Health must not expose client id values.');
            assertTrue(! str_contains($encoded, 'sentinel-client-secret'), 'Health must not expose client secret values.');
        } finally {
            config([
                'superpdp.client_id' => $previous['id'],
                'superpdp.client_secret' => $previous['secret'],
            ]);
        }
    },
];
