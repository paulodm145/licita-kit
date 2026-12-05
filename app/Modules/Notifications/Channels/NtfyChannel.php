<?php

namespace App\Modules\Notifications\Channels;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Messages\NtfyMessage;
use App\Modules\Notifications\NotificationRouter;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;

/**
 * Push para o celular pelo ntfy (https://ntfy.sh ou servidor próprio).
 * O usuário assina o tópico no app do ntfy; o tópico é aleatório e funciona
 * como senha, então nunca é exibido para outros usuários.
 */
class NtfyChannel
{
    public function __construct(private NotificationRouter $router) {}

    public function send(User $notifiable, Notification $notification): void
    {
        /** @var NtfyMessage $message */
        $message = $notification->toNtfy($notifiable);

        foreach ($this->router->routesFor($notifiable, NotificationChannel::Ntfy) as $route) {
            $request = Http::timeout(10)
                ->retry(2, 500)
                ->withHeaders(array_filter([
                    // Cabeçalhos HTTP aceitam só ASCII com segurança; o ntfy decodifica RFC 2047.
                    'Title' => mb_encode_mimeheader($message->title, 'UTF-8', 'B'),
                    'Priority' => (string) $message->priority,
                    'Tags' => implode(',', $message->tags),
                    'Click' => $message->clickUrl,
                    'Markdown' => 'yes',
                ]));

            if ($token = config('services.ntfy.token')) {
                $request = $request->withToken($token);
            }

            $request->withBody($message->body, 'text/plain')
                ->post(rtrim(config('services.ntfy.url'), '/').'/'.$route->target)
                ->throw();
        }
    }
}
