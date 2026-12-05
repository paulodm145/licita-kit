<?php

namespace App\Modules\Notifications\Notifications;

use App\Models\User;

class TestAlert extends AlertNotification
{
    public function content(User $notifiable): AlertContent
    {
        return new AlertContent(
            title: 'Teste de alerta do licita-kit',
            lines: [
                "Olá, {$notifiable->name}.",
                'Se você recebeu esta mensagem, este canal está pronto para os alertas de editais.',
            ],
            actionText: 'Abrir o licita-kit',
            actionUrl: config('app.url'),
            tags: ['white_check_mark'],
        );
    }
}
