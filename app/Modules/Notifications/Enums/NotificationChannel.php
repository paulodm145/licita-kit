<?php

namespace App\Modules\Notifications\Enums;

enum NotificationChannel: string
{
    case Mail = 'mail';
    case Telegram = 'telegram';
    case Ntfy = 'ntfy';

    public function label(): string
    {
        return match ($this) {
            self::Mail => 'E-mail',
            self::Telegram => 'Telegram',
            self::Ntfy => 'Push (ntfy)',
        };
    }
}
