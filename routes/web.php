<?php

use App\Modules\Edital\Http\Controllers\EditalController;
use App\Modules\Notifications\Http\Controllers\NotificationRouteController;
use App\Modules\Notifications\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');

Route::post('/editais/analyze', [EditalController::class, 'analyze'])
    ->name('editais.analyze');

// Alertas: canais do usuário logado.
Route::middleware(['auth', 'tenant'])->prefix('notification-routes')->name('notification-routes.')->group(function () {
    Route::get('/', [NotificationRouteController::class, 'index'])->name('index');
    Route::post('test', [NotificationRouteController::class, 'test'])->name('test');
    Route::post('{channel}', [NotificationRouteController::class, 'store'])->name('store');
    Route::delete('{channel}', [NotificationRouteController::class, 'destroy'])->name('destroy');
});

Route::post('webhooks/telegram', TelegramWebhookController::class)->name('webhooks.telegram');
