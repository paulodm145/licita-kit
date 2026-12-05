<?php

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Messages\TelegramMessage;
use App\Modules\Notifications\Models\NotificationRoute;
use App\Modules\Notifications\TelegramBot;
use App\Modules\Tenancy\Scopes\TenantScope;

/**
 * Trata mensagens recebidas pelo bot. Hoje só conclui o vínculo do chat com
 * o usuário quando chega "/start CODIGO" pelo deep link.
 */
class HandleTelegramUpdate
{
    private const LINK_TTL_HOURS = 24;

    public function __construct(private TelegramBot $bot) {}

    /**
     * @param  array<string, mixed>  $update
     */
    public function handle(array $update): void
    {
        $chatId = data_get($update, 'message.chat.id');
        $text = trim((string) data_get($update, 'message.text', ''));

        if ($chatId === null || ! str_starts_with($text, '/start')) {
            return;
        }

        $code = trim(substr($text, strlen('/start')));

        // Webhook não tem tenant: o código de uso único identifica a rota.
        $route = $code === '' ? null : NotificationRoute::withoutGlobalScope(TenantScope::class)
            ->where('channel', NotificationChannel::Telegram)
            ->where('link_code', $code)
            ->where('updated_at', '>=', now()->subHours(self::LINK_TTL_HOURS))
            ->first();

        if ($route === null) {
            $this->bot->sendMessage((string) $chatId, new TelegramMessage(
                'Link inválido ou expirado. Gere um novo link no licita-kit.'
            ));

            return;
        }

        $route->forceFill([
            'target' => (string) $chatId,
            'verified_at' => now(),
            'link_code' => null,
        ])->save();

        $this->bot->sendMessage((string) $chatId, new TelegramMessage(
            '<b>Pronto!</b> Você vai receber aqui os alertas do licita-kit.'
        ));
    }
}
