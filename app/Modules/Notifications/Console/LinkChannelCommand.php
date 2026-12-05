<?php

namespace App\Modules\Notifications\Console;

use App\Models\User;
use App\Modules\Notifications\Actions\LinkNotificationChannel;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Console\Command;

class LinkChannelCommand extends Command
{
    protected $signature = 'notify:link {email} {channel : mail, telegram ou ntfy}';

    protected $description = 'Cadastra um canal de alertas para o usuário e mostra como concluir';

    public function handle(LinkNotificationChannel $link, CurrentTenant $current): int
    {
        $channel = NotificationChannel::tryFrom($this->argument('channel'));
        $user = User::where('email', $this->argument('email'))->first();

        if ($channel === null || $user === null) {
            $this->error($channel === null ? 'Canal inválido: use mail, telegram ou ntfy.' : 'Usuário não encontrado.');

            return self::FAILURE;
        }

        $result = $current->run($user->tenant, fn () => $link->handle($user, $channel));

        $this->info($result['instructions']);

        if ($result['url'] !== null) {
            $this->line($result['url']);
        }

        return self::SUCCESS;
    }
}
