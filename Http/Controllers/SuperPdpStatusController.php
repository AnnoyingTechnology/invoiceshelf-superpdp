<?php

namespace Modules\SuperPdp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SuperPdp\Services\SuperPdpHealthService;

class SuperPdpStatusController extends Controller
{
    public function __invoke(Request $request, SuperPdpHealthService $healthService)
    {
        return response()->json($healthService->snapshot($request->boolean('remote')));
    }
}
