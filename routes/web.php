<?php

use Illuminate\Support\Facades\Route;
use SMMahfujurRahman\ProjectPlanGenerator\Http\Controllers\ProjectPlannerController;
use SMMahfujurRahman\ProjectPlanGenerator\Http\Controllers\PdfController;
use SMMahfujurRahman\ProjectPlanGenerator\Http\Controllers\PdfPreviewController;

// Check if routes are enabled
if (config('projectplanner.route.enabled', true)) {
    Route::group([
        'prefix' => config('projectplanner.route.prefix', 'project-planner'),
        'middleware' => config('projectplanner.route.middleware', ['web']),
        'as' => config('projectplanner.route.name', 'projectplanner.'),
    ], function () {
        // Main dashboard
        Route::get('/', [ProjectPlannerController::class, 'index'])->name('index');

        // API endpoints for import/export
        Route::post('/import/pdf', [PdfController::class, 'importPDF'])->name('import.pdf');
        Route::post('/export/pdf', [PdfController::class, 'exportPDF'])->name('export.pdf');

        // PDF Preview (Development)
        Route::get('/pdf-preview', [PdfPreviewController::class, 'index'])->name('pdf.preview.index');
        Route::post('/pdf-preview/render', [PdfPreviewController::class, 'preview'])->name('pdf.preview');

        // Config endpoint (for frontend)
        Route::get('/config', [ProjectPlannerController::class, 'getConfig'])->name('config');
    });
}
