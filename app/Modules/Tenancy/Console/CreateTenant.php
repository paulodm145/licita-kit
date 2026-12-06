<?php

namespace App\Modules\Tenancy\Console;

use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateTenant extends Command
{
    protected $signature = 'tenant:create
        {name : Nome da organização}
        {email : E-mail do primeiro usuário}
        {--user-name= : Nome do usuário (padrão: parte do e-mail antes do @)}';

    protected $description = 'Cria uma organização (tenant) com o primeiro usuário';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));

        if (User::where('email', $email)->exists()) {
            $this->error("Usuário {$email} já existe.");

            return self::FAILURE;
        }

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $password = Str::password(16);

        [$tenant, $user] = DB::transaction(function () use ($email, $password) {
            $tenant = Tenant::create(['name' => $this->argument('name')]);

            $user = new User([
                'name' => $this->option('user-name') ?: Str::before($email, '@'),
                'email' => $email,
                'password' => $password,
            ]);
            $user->tenant()->associate($tenant);
            $user->save();

            return [$tenant, $user];
        });

        $this->info("Organização {$tenant->name} criada ({$tenant->id}).");
        $this->line("Usuário: {$user->email}");
        $this->line("Senha temporária: {$password}");
        $this->warn('Guarde a senha agora: ela não é exibida de novo.');

        return self::SUCCESS;
    }
}
