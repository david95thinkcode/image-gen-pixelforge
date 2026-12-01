<?php

use App\Http\Controllers\Api\ImageGenerationController as ApiImageGenerationController;
use App\Http\Controllers\Api\UsageController as ApiUsageController;
use App\Http\Controllers\CreditsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImageGenerationController;
use App\Http\Controllers\UsageController;
use App\Http\Controllers\WebhookHandlerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect(route('dashboard'));
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'home'])
        ->name('dashboard');

    Route::get('/chats', [ImageGenerationController::class, 'index'])
        ->name('chat.index');
    Route::get('/usage', UsageController::class)
        ->name('usage.index');
    Route::get('/credits', [CreditsController::class, 'index'])
        ->name('credits.index');
    Route::post('/credits/purchase', [CreditsController::class, 'purchase'])
        ->name('credits.purchase');
});


Route::prefix('/api/v1/')->group(function () {
    Route::get('/generations', [ApiImageGenerationController::class, 'index'])->name('api.generations.index');
    Route::get('/generations/{id}', [ApiImageGenerationController::class, 'show'])->name('api.generations.show');
    Route::post('/generate', [ApiImageGenerationController::class, 'store'])->name('api.generation.submit');
    Route::post('/estimate', [ApiImageGenerationController::class, 'getGenerationEstimate']);

    Route::get('/usage', [ApiUsageController::class, 'getUsage'])->name('api.usage.index');
    Route::get('/usage/history', [ApiUsageController::class, 'history'])->name('api.usage.history');
    Route::get('/usage/history/{id}', [ApiUsageController::class, 'historyDetails'])->name('api.usage.history.details');
});

Route::post('/hooks/pixelforge', WebhookHandlerController::class)
    ->name('hooks.post');

require __DIR__.'/settings.php';
