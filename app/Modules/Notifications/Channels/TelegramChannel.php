<?php

namespace App\Modules\Notifications\Channels;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Messages\TelegramMessage;
use App\Modules\Notifications\NotificationRouter;
use App\Modules\Notifications\TelegramBot;
use Illuminate\Notifications\Notification;

class TelegramChannel
{
    public function __construct(
        private NotificationRouter $router,
        private TelegramBot $bot,
    ) {}

    public function send(User $notifiable, Notification $notification): void
    {
        /** @var TelegramMessage $message */
        $message = $notification->toTelegram($notifiable);

        foreach ($this->router->routesFor($notifiable, NotificationChannel::Telegram) as $route) {
            $this->bot->sendMessage($route->target, $message);
        }
    }
}
