<?php

namespace App\Modules\Notifications;

use App\Modules\Notifications\Messages\TelegramMessage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente mínimo da Bot API do Telegram. Um único bot da plataforma atende
 * todos os tenants; cada usuário vincula o próprio chat pelo deep link.
 */
class TelegramBot
{
    public function isConfigured(): bool
    {
        return filled(config('services.telegram.bot_token'));
    }

    public function sendMessage(string $chatId, TelegramMessage $message): void
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $message->text,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ];

        if ($message->buttonUrl !== null) {
            $payload['reply_markup'] = [
                'inline_keyboard' => [[['text' => $message->buttonText ?? 'Abrir', 'url' => $message->buttonUrl]]],
            ];
        }

        $this->call('sendMessage', $payload);
    }

    public function setWebhook(string $url, string $secret): void
    {
        $this->call('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message'],
        ]);
    }

    public function deepLink(string $code): string
    {
        $username = config('services.telegram.bot_username');

        if (blank($username)) {
            throw new RuntimeException('Defina TELEGRAM_BOT_USERNAME no .env.');
        }

        return "https://t.me/{$username}?start={$code}";
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function call(string $method, array $payload): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Defina TELEGRAM_BOT_TOKEN no .env.');
        }

        $this->http()->post($method, $payload)->throw();
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl('https://api.telegram.org/bot'.config('services.telegram.bot_token').'/')
            ->timeout(10)
            ->retry(2, 500)
            ->asJson();
    }
}
