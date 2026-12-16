<?php

use App\Http\Controllers\Api\AppVersionController;
use App\Http\Controllers\Api\LicenseApiController;
use App\Http\Controllers\Api\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/app/version', [AppVersionController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('api.app.version');

Route::prefix('v1/license')
    ->middleware(['arcmove.agent'])
    ->group(function (): void {
        Route::post('/activate', [LicenseApiController::class, 'activate'])
            ->middleware('throttle:license-activate')
            ->name('api.v1.license.activate');

        Route::post('/verify', [LicenseApiController::class, 'verify'])
            ->middleware('throttle:license-verify')
            ->name('api.v1.license.verify');
    });

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])
    ->name('api.webhooks.midtrans');
