<?php

namespace App\Modules\Tenancy\Console\Concerns;

use App\Models\User;
use App\Modules\Tenancy\CurrentTenant;
use Closure;

/**
 * Para comandos que mexem em dados do tenant: exige --user=email e executa
 * o callback no tenant desse usuário.
 */
trait RunsInUserTenant
{
    protected function runInUserTenant(Closure $callback): int
    {
        $email = $this->option('user');
        $user = $email ? User::where('email', $email)->first() : null;

        if ($user === null) {
            $this->error($email ? "Usuário {$email} não encontrado." : 'Informe o dono dos dados com --user=email.');

            return self::FAILURE;
        }

        return app(CurrentTenant::class)->run($user->tenant, fn () => $callback($user));
    }
}
