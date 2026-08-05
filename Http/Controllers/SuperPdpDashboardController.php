<?php

namespace Modules\SuperPdp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\SuperPdp\Services\SuperPdpDashboardService;

class SuperPdpDashboardController extends Controller
{
    public function __invoke(Request $request, SuperPdpDashboardService $dashboardService)
    {
        abort_unless($request->user()?->isOwner(), 403);

        $validated = $request->validate([
            'remote' => ['sometimes', 'boolean'],
            'direction' => ['nullable', Rule::in(['in', 'out'])],
            'status' => ['nullable', 'string', 'max:64'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json($dashboardService->snapshot(
            companyId: (int) $request->header('company'),
            includeRemote: $request->boolean('remote'),
            direction: $validated['direction'] ?? null,
            status: $validated['status'] ?? null,
            limit: (int) ($validated['limit'] ?? 50),
        ));
    }
}
