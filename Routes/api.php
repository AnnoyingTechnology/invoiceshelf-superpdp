<?php

use Illuminate\Support\Facades\Route;
use Modules\SuperPdp\Http\Controllers\SuperPdpDashboardController;
use Modules\SuperPdp\Http\Controllers\SuperPdpStatusController;

Route::middleware(['api', 'auth:sanctum', 'company'])
    ->prefix('api/v1/superpdp')
    ->group(function () {
        Route::get('/status', SuperPdpStatusController::class);
        Route::get('/dashboard', SuperPdpDashboardController::class);
    });
