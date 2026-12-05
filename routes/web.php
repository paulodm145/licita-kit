<?php

use App\Modules\Ai\Http\Controllers\AiCredentialController;
use App\Modules\Edital\Http\Controllers\EditalController;
use App\Modules\Insight\Http\Controllers\BiddingToolsController;
use App\Modules\Insight\Http\Controllers\RiskAnalysisController;
use App\Modules\Notifications\Http\Controllers\NotificationRouteController;
use App\Modules\Notifications\Http\Controllers\TelegramWebhookController;
use App\Modules\Radar\Http\Controllers\RadarMatchController;
use App\Modules\Radar\Http\Controllers\RadarSearchController;
use App\Modules\Tenancy\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::view('/', 'app')->middleware(['auth', 'tenant']);

Route::post('/editais/analyze', [EditalController::class, 'analyze'])
    ->middleware(['auth', 'tenant'])
    ->name('editais.analyze');

// Chave de IA da organização (BYOK).
Route::middleware(['auth', 'tenant'])->prefix('ai-credentials')->name('ai-credentials.')->group(function () {
    Route::get('/', [AiCredentialController::class, 'index'])->name('index');
    Route::put('{provider}', [AiCredentialController::class, 'update'])->name('update');
    Route::delete('{provider}', [AiCredentialController::class, 'destroy'])->name('destroy');
});

// Insight: calculadoras e análise estratégica do edital.
Route::middleware(['auth', 'tenant'])->prefix('insight')->name('insight.')->group(function () {
    Route::post('bid-range', [BiddingToolsController::class, 'bidRange'])->name('bid-range');
    Route::post('deadlines', [BiddingToolsController::class, 'deadlines'])->name('deadlines');
    Route::post('editais/{document}/risk-analysis', [RiskAnalysisController::class, 'store'])
        ->whereNumber('document')->name('risk-analysis.store');
    Route::get('editais/{document}/risk-analysis', [RiskAnalysisController::class, 'show'])
        ->whereNumber('document')->name('risk-analysis.show');
});

// Alertas: canais do usuário logado.
Route::middleware(['auth', 'tenant'])->prefix('notification-routes')->name('notification-routes.')->group(function () {
    Route::get('/', [NotificationRouteController::class, 'index'])->name('index');
    Route::post('test', [NotificationRouteController::class, 'test'])->name('test');
    Route::post('{channel}', [NotificationRouteController::class, 'store'])->name('store');
    Route::delete('{channel}', [NotificationRouteController::class, 'destroy'])->name('destroy');
});

// Radar de editais (PNCP).
Route::middleware(['auth', 'tenant'])->prefix('radar')->name('radar.')->group(function () {
    Route::get('matches', [RadarMatchController::class, 'index'])->name('matches.index');
    Route::post('matches/{match}/seen', [RadarMatchController::class, 'markSeen'])->name('matches.seen');
    Route::post('searches/{search}/run', [RadarSearchController::class, 'run'])->name('searches.run');
    Route::apiResource('searches', RadarSearchController::class);
});

Route::post('webhooks/telegram', TelegramWebhookController::class)->name('webhooks.telegram');
