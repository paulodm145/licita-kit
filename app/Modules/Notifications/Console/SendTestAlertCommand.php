<?php

namespace App\Modules\Notifications\Console;

use App\Models\User;
use App\Modules\Notifications\NotificationRouter;
use App\Modules\Notifications\Notifications\TestAlert;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Console\Command;

class SendTestAlertCommand extends Command
{
    protected $signature = 'notify:test {email}';

    protected $description = 'Envia um alerta de teste para todos os canais ativos do usuário';

    public function handle(CurrentTenant $current, NotificationRouter $router): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Usuário não encontrado.');

            return self::FAILURE;
        }

        $current->run($user->tenant, function () use ($user, $router) {
            $this->line('Canais: '.implode(', ', array_map(class_basename(...), $router->viaFor($user))));
            $user->notifyNow(new TestAlert);
        });

        $this->info('Alerta de teste enviado.');

        return self::SUCCESS;
    }
}
