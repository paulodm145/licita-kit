<?php

namespace App\Modules\Notifications\Notifications;

use App\Models\User;
use App\Modules\Notifications\Messages\NtfyMessage;
use App\Modules\Notifications\Messages\TelegramMessage;
use App\Modules\Notifications\NotificationRouter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base dos alertas do licita-kit. A subclasse descreve o conteúdo uma vez e o
 * alerta sai em todos os canais que o usuário cadastrou.
 */
abstract class AlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract public function content(User $notifiable): AlertContent;

    /**
     * @return string[]
     */
    public function via(User $notifiable): array
    {
        return app(NotificationRouter::class)->viaFor($notifiable);
    }

    public function toMail(User $notifiable): MailMessage
    {
        $content = $this->content($notifiable);
        $mail = (new MailMessage)->subject($content->title)->greeting($content->title);

        foreach ($content->lines as $line) {
            $mail->line($line);
        }

        if ($content->actionUrl !== null) {
            $mail->action($content->actionText ?? 'Abrir', $content->actionUrl);
        }

        return $mail;
    }

    public function toTelegram(User $notifiable): TelegramMessage
    {
        $content = $this->content($notifiable);
        $escape = fn (string $text) => htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $text = '<b>'.$escape($content->title)."</b>\n\n"
            .implode("\n", array_map($escape, $content->lines));

        return new TelegramMessage(
            text: mb_substr($text, 0, 4000),
            buttonText: $content->actionText,
            buttonUrl: $content->actionUrl,
        );
    }

    public function toNtfy(User $notifiable): NtfyMessage
    {
        $content = $this->content($notifiable);

        return new NtfyMessage(
            title: $content->title,
            body: mb_substr(implode("\n", $content->lines), 0, 3500),
            clickUrl: $content->actionUrl,
            priority: $content->priority,
            tags: $content->tags,
        );
    }
}
