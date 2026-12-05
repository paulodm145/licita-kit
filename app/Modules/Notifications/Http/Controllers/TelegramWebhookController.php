<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Actions\HandleTelegramUpdate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, HandleTelegramUpdate $handler): Response
    {
        $expected = (string) config('services.telegram.webhook_secret');
        $received = (string) $request->header('X-Telegram-Bot-Api-Secret-Token');

        abort_if($expected === '' || ! hash_equals($expected, $received), 403);

        try {
            $handler->handle($request->json()->all());
        } catch (Throwable $e) {
            // Responder 200 mesmo assim: senão o Telegram reenvia o update sem parar.
            Log::warning('Falha ao tratar update do Telegram', ['error' => $e->getMessage()]);
        }

        return response()->noContent(200);
    }
}
