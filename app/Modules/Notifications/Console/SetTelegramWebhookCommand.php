<?php

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\TelegramBot;
use Illuminate\Console\Command;

class SetTelegramWebhookCommand extends Command
{
    protected $signature = 'telegram:set-webhook';

    protected $description = 'Registra no Telegram o webhook do bot (APP_URL/webhooks/telegram)';

    public function handle(TelegramBot $bot): int
    {
        $secret = (string) config('services.telegram.webhook_secret');

        if ($secret === '' || ! $bot->isConfigured()) {
            $this->error('Defina TELEGRAM_BOT_TOKEN e TELEGRAM_WEBHOOK_SECRET no .env.');

            return self::FAILURE;
        }

        $url = route('webhooks.telegram');
        $bot->setWebhook($url, $secret);

        $this->info("Webhook registrado: {$url}");

        return self::SUCCESS;
    }
}
