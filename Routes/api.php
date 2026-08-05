<?php

use Illuminate\Support\Facades\Route;
use Modules\SuperPdp\Http\Controllers\SuperPdpDashboardController;
use Modules\SuperPdp\Http\Controllers\SuperPdpManualOperationsController;
use Modules\SuperPdp\Http\Controllers\SuperPdpStatusController;

Route::middleware(['api', 'auth:sanctum', 'company'])
    ->prefix('api/v1/superpdp')
    ->group(function () {
        Route::get('/status', SuperPdpStatusController::class);
        Route::get('/dashboard', SuperPdpDashboardController::class);
        Route::get('/manual', [SuperPdpManualOperationsController::class, 'workspace']);
        Route::post('/outgoing/{invoice}/check', [SuperPdpManualOperationsController::class, 'check']);
        Route::post('/outgoing/{invoice}/prepare', [SuperPdpManualOperationsController::class, 'prepare']);
        Route::post('/syncs/{sync}/submit', [SuperPdpManualOperationsController::class, 'submit']);
        Route::post('/syncs/{sync}/refresh', [SuperPdpManualOperationsController::class, 'refresh']);
        Route::get('/syncs/{sync}', [SuperPdpManualOperationsController::class, 'detail']);
        Route::get('/syncs/{sync}/artifacts/{kind}', [SuperPdpManualOperationsController::class, 'artifact']);
        Route::get('/incoming/preview', [SuperPdpManualOperationsController::class, 'previewIncoming']);
        Route::post('/incoming/{remoteInvoice}/receive', [SuperPdpManualOperationsController::class, 'receive']);
        Route::post('/syncs/{sync}/import', [SuperPdpManualOperationsController::class, 'import']);
    });
