<?php

namespace Modules\SuperPdp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SuperPdp\Services\SuperPdpHealthService;

class SuperPdpStatusController extends Controller
{
    public function __invoke(Request $request, SuperPdpHealthService $healthService)
    {
        abort_unless($request->user()?->isOwner(), 403);

        return response()->json($healthService->snapshot(
            includeRemote: $request->boolean('remote'),
            companyId: (int) $request->header('company'),
        ));
    }
}
