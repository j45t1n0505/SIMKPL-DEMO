<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\VesselDocumentApiController;
use App\Http\Controllers\Api\V1\VesselMovementApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('health', HealthController::class)->name('health');

    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');

        Route::get('dashboard/stats', [DashboardApiController::class, 'stats'])->name('dashboard.stats');
        Route::get('dashboard/v2-overview', [DashboardApiController::class, 'v2Overview'])->name('dashboard.v2-overview');
        Route::get('master-data', [MasterDataController::class, 'index'])->name('master-data.index');

        Route::get('vessel-movements/export/excel', [VesselMovementApiController::class, 'export'])
            ->name('vessel-movements.export');
        Route::get('vessel-movements/{vesselMovement}/export/excel', [VesselMovementApiController::class, 'exportSingle'])
            ->name('vessel-movements.export-single');

        Route::get('vessel-movements', [VesselMovementApiController::class, 'index'])->name('vessel-movements.index');
        Route::post('vessel-movements', [VesselMovementApiController::class, 'store'])->name('vessel-movements.store');
        Route::get('vessel-movements/{vesselMovement}', [VesselMovementApiController::class, 'show'])->name('vessel-movements.show');
        Route::match(['put', 'patch'], 'vessel-movements/{vesselMovement}', [VesselMovementApiController::class, 'update'])
            ->name('vessel-movements.update');
        Route::delete('vessel-movements/{vesselMovement}', [VesselMovementApiController::class, 'destroy'])
            ->name('vessel-movements.destroy');
        Route::patch('vessel-movements/{vesselMovement}/status', [VesselMovementApiController::class, 'updateStatus'])
            ->name('vessel-movements.status');
        Route::patch('vessel-movements/{vesselMovement}/quick-status', [VesselMovementApiController::class, 'quickStatus'])
            ->name('vessel-movements.quick-status');

        Route::get('vessel-documents/{vesselDocument}/download', [VesselDocumentApiController::class, 'download'])
            ->name('vessel-documents.download');
    });
});
