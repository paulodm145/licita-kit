<?php

namespace App\Modules\Notifications\Actions;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Models\NotificationRoute;
use App\Modules\Notifications\TelegramBot;
use Illuminate\Support\Str;

/**
 * Cadastra (ou renova) um canal para o usuário e devolve o que ele precisa
 * fazer para concluir: o link do Telegram ou o tópico do ntfy.
 */
class LinkNotificationChannel
{
    public function __construct(private TelegramBot $telegram) {}

    /**
     * @return array{route: NotificationRoute, instructions: string, url: ?string}
     */
    public function handle(User $user, NotificationChannel $channel): array
    {
        $route = NotificationRoute::firstOrNew(['user_id' => $user->getKey(), 'channel' => $channel]);
        $route->enabled = true;

        $result = match ($channel) {
            NotificationChannel::Mail => $this->mail($route, $user),
            NotificationChannel::Telegram => $this->telegram($route),
            NotificationChannel::Ntfy => $this->ntfy($route),
        };

        $route->save();

        return ['route' => $route, ...$result];
    }

    /**
     * @return array{instructions: string, url: null}
     */
    private function mail(NotificationRoute $route, User $user): array
    {
        // Por enquanto só o e-mail da própria conta, que já é do usuário.
        $route->target = $user->email;
        $route->verified_at = now();

        return ['instructions' => "Alertas por e-mail ativados para {$user->email}.", 'url' => null];
    }

    /**
     * @return array{instructions: string, url: string}
     */
    private function telegram(NotificationRoute $route): array
    {
        $route->link_code = Str::random(32);
        $route->target = null;
        $route->verified_at = null;

        return [
            'instructions' => 'Abra o link no celular e toque em Iniciar no bot. O link vale por 24 horas.',
            'url' => $this->telegram->deepLink($route->link_code),
        ];
    }

    /**
     * @return array{instructions: string, url: string}
     */
    private function ntfy(NotificationRoute $route): array
    {
        // O tópico é a senha do canal no ntfy.sh: longo e aleatório.
        $route->target ??= 'lk-'.Str::lower(Str::random(32));
        $route->verified_at = now();

        $url = rtrim(config('services.ntfy.url'), '/').'/'.$route->target;

        return [
            'instructions' => "Instale o app ntfy, toque em + e assine o tópico {$route->target} no servidor ".config('services.ntfy.url').'.',
            'url' => $url,
        ];
    }
}
