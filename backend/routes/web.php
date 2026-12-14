<?php

use App\Http\Controllers\VesselDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('filament.portal.pages.dashboard')
        : redirect()->route('filament.portal.auth.login');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/documents/{document}/preview', [VesselDocumentController::class, 'preview'])
        ->name('documents.preview');
    Route::get('/documents/{document}/download', [VesselDocumentController::class, 'download'])
        ->name('documents.download');
});
