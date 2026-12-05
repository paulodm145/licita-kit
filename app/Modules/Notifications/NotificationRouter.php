<?php

namespace App\Modules\Notifications;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Models\NotificationRoute;
use Illuminate\Support\Collection;

/**
 * Interface pública do módulo para saber por onde avisar um usuário.
 */
class NotificationRouter
{
    /**
     * @return Collection<int, NotificationRoute>
     */
    public function routesFor(User $user, ?NotificationChannel $channel = null): Collection
    {
        return NotificationRoute::query()
            ->where('user_id', $user->getKey())
            ->when($channel, fn ($query) => $query->where('channel', $channel))
            ->deliverable()
            ->get();
    }

    /**
     * Canais do Laravel Notifications a usar para o usuário. Sem rota
     * cadastrada, o padrão é o e-mail da conta.
     *
     * @return string[]
     */
    public function viaFor(User $user): array
    {
        $routes = $this->routesFor($user);

        if ($routes->isEmpty()) {
            return ['mail'];
        }

        return $routes->map(fn (NotificationRoute $route) => match ($route->channel) {
            NotificationChannel::Mail => 'mail',
            NotificationChannel::Telegram => Channels\TelegramChannel::class,
            NotificationChannel::Ntfy => Channels\NtfyChannel::class,
        })->unique()->values()->all();
    }

    public function mailTargetFor(User $user): string
    {
        return $this->routesFor($user, NotificationChannel::Mail)->first()?->target ?? $user->email;
    }
}
