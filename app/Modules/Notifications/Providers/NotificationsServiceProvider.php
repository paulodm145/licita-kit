<?php

namespace App\Modules\Notifications\Providers;

use App\Modules\Notifications\Console\LinkChannelCommand;
use App\Modules\Notifications\Console\SendTestAlertCommand;
use App\Modules\Notifications\Console\SetTelegramWebhookCommand;
use Illuminate\Support\ServiceProvider;

class NotificationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                LinkChannelCommand::class,
                SendTestAlertCommand::class,
                SetTelegramWebhookCommand::class,
            ]);
        }
    }
}
