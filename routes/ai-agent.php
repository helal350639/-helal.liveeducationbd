<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AIAgent\Admin\DashboardController;
use App\Http\Controllers\AIAgent\Admin\ModuleController;
use App\Http\Controllers\AIAgent\Admin\DevelopmentController;
use App\Http\Controllers\AIAgent\Admin\AuditController;
use App\Http\Controllers\AIAgent\Admin\ProviderController;
use App\Http\Controllers\AIAgent\Admin\GenerationController;

/* All AI Agent routes remain in this single route file. */
Route::middleware([
    'auth',
    'lebd.role-access',
    \App\Http\Middleware\AIAgent\AdminAccess::class,
])
    ->prefix('admin/ai-agent')
    ->name('admin.ai-agent.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::get('/modules', [ModuleController::class, 'index'])->name('modules');
        Route::post('/modules/{key}', [ModuleController::class, 'update'])->name('modules.update');
        Route::get('/providers', [ProviderController::class, 'index'])->name('providers');
        Route::post('/providers/{key}', [ProviderController::class, 'update'])->name('providers.update');
        Route::post('/providers/{key}/test', [ProviderController::class, 'test'])->name('providers.test');
        Route::get('/generation', [GenerationController::class, 'index'])->name('generation');
        Route::post('/generation', [GenerationController::class, 'generate'])->middleware('throttle:10,1')->name('generation.run');
        Route::get('/plan', [DevelopmentController::class, 'plan'])->name('plan');
        Route::get('/progress', [DevelopmentController::class, 'index'])->name('progress');
        Route::post('/progress/{phase}', [DevelopmentController::class, 'update'])->name('progress.update');
        Route::get('/logs', [AuditController::class, 'index'])->name('logs');
        Route::get('/changelog', [DevelopmentController::class, 'changelog'])->name('changelog');
    });
