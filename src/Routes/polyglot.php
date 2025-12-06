<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use LaravelPolyglot\Http\Controllers\ApiController;
use LaravelPolyglot\Http\Controllers\DashboardController;
use LaravelPolyglot\Http\Controllers\InlineUpdateController;

Route::group([
    'prefix' => config('polyglot.ui.route_prefix', 'polyglot'),
    'middleware' => config('polyglot.ui.middleware', ['web']),
], function (): void {
    Route::get('/dashboard', DashboardController::class)
        ->name('polyglot.dashboard');

    Route::post('/inline-update', InlineUpdateController::class)
        ->name('polyglot.inline-update');

    Route::get('/api/pending', [ApiController::class, 'pending'])
        ->name('polyglot.api.pending');

    Route::post('/api/bulk-approve', [ApiController::class, 'bulkApprove'])
        ->name('polyglot.api.bulk-approve');

    Route::post('/api/import', [ApiController::class, 'import'])
        ->name('polyglot.api.import');

    Route::view('/docs', 'polyglot::docs')
        ->name('polyglot.docs');

    Route::view('/documentation', 'polyglot::docs');
});
