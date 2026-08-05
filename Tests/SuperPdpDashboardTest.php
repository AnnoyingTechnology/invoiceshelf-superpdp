<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpDashboardService;
use Modules\SuperPdp\Services\SuperPdpHealthService;

function dashboardCompany(string $name): Company
{
    return Company::query()->create([
        'name' => $name,
        'unique_hash' => Str::random(20),
        'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
    ]);
}

return [
    'dashboard scopes operational rows to the selected company and redacts metadata' => function (): void {
        withRolledBackDatabase(function (): void {
            $company = dashboardCompany('Dashboard company');
            $otherCompany = dashboardCompany('Other dashboard company');

            SuperPdpInvoiceSync::query()->create([
                'company_id' => $company->id,
                'direction' => 'out',
                'external_id' => uniqueExternalId('dashboard-visible'),
                'status' => 'submission_failed',
                'last_error' => 'Provider request failed safely.',
                'metadata' => ['private_invoice_payload' => 'must-not-leave-server'],
            ]);
            SuperPdpInvoiceSync::query()->create([
                'company_id' => $otherCompany->id,
                'direction' => 'in',
                'external_id' => uniqueExternalId('dashboard-hidden'),
                'status' => 'received',
                'metadata' => ['other_company_data' => 'must-not-cross-company-boundary'],
            ]);

            $service = new SuperPdpDashboardService(new SuperPdpHealthService(app(SuperPdpClient::class)));
            $snapshot = $service->snapshot((int) $company->id);
            $encoded = json_encode($snapshot, JSON_THROW_ON_ERROR);

            assertSameValue(1, $snapshot['activity']['total'], 'Dashboard activity should include only the selected company.');
            assertSameValue('out', $snapshot['activity']['rows'][0]['direction'], 'The selected company row should be returned.');
            assertSameValue(1, $snapshot['health']['local']['sync_rows'], 'Health totals should use the same company scope.');
            assertTrue(! str_contains($encoded, 'must-not-leave-server'), 'Dashboard must not expose stored provider or invoice metadata.');
            assertTrue(! str_contains($encoded, 'must-not-cross-company-boundary'), 'Dashboard must not expose another company metadata.');
        });
    },

    'dashboard API rejects unauthenticated requests' => function (): void {
        $request = Request::create('/api/v1/superpdp/dashboard', 'GET', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_COMPANY' => '1',
        ]);
        $response = app(Kernel::class)->handle($request);

        assertSameValue(401, $response->getStatusCode(), 'The native dashboard API must use InvoiceShelf authentication.');
    },

    'dashboard API rejects a non-owner company member' => function (): void {
        withRolledBackDatabase(function (): void {
            $user = User::query()->create([
                'name' => 'SUPER PDP dashboard member',
                'email' => 'superpdp-dashboard-member-'.Str::lower(Str::random(8)).'@example.test',
                'role' => 'user',
                'password' => bcrypt(Str::random(24)),
            ]);
            $company = dashboardCompany('Member dashboard company');
            $user->companies()->attach($company->id);
            Auth::guard('web')->login($user);

            try {
                $request = Request::create('/api/v1/superpdp/dashboard', 'GET', server: [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_COMPANY' => (string) $company->id,
                ]);
                $response = app(Kernel::class)->handle($request);

                assertSameValue(403, $response->getStatusCode(), 'A non-owner member must not receive SUPER PDP operational data.');
            } finally {
                Auth::guard('web')->logout();
            }
        });
    },

    'dashboard API permits the selected company owner' => function (): void {
        withRolledBackDatabase(function (): void {
            $previousSecret = config('superpdp.client_secret');
            config(['superpdp.client_secret' => 'dashboard-secret-sentinel']);
            $user = User::query()->create([
                'name' => 'SUPER PDP dashboard owner',
                'email' => 'superpdp-dashboard-'.Str::lower(Str::random(8)).'@example.test',
                'role' => 'super admin',
                'password' => bcrypt(Str::random(24)),
            ]);
            $company = dashboardCompany('Owned dashboard company');
            $company->forceFill(['owner_id' => $user->id])->save();
            $user->companies()->attach($company->id);
            Auth::guard('web')->login($user);

            try {
                $request = Request::create('/api/v1/superpdp/dashboard', 'GET', server: [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_COMPANY' => (string) $company->id,
                ]);
                $response = app(Kernel::class)->handle($request);

                assertSameValue(200, $response->getStatusCode(), 'The selected company owner should be allowed to view the dashboard.');
                assertTrue(! str_contains($response->getContent(), 'dashboard-secret-sentinel'), 'Dashboard API must not expose the configured client secret.');
            } finally {
                Auth::guard('web')->logout();
                config(['superpdp.client_secret' => $previousSecret]);
            }
        });
    },
];
