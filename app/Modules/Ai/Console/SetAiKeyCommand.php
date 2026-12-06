<?php

namespace App\Modules\Ai\Console;

use App\Modules\Ai\Enums\AiDriver;
use App\Modules\Ai\Models\AiCredential;
use App\Modules\Tenancy\Console\Concerns\RunsInUserTenant;
use Illuminate\Console\Command;

class SetAiKeyCommand extends Command
{
    use RunsInUserTenant;

    protected $signature = 'ai:set-key
        {--user= : E-mail de um usuário da organização}
        {--provider=openai : Provedor de IA}
        {--chat-model= : Modelo de chat (opcional)}
        {--stdin : Lê a chave da entrada padrão, para scripts (não aparece em argumentos nem no histórico)}';

    protected $description = 'Cadastra a chave de IA da organização (BYOK)';

    public function handle(): int
    {
        $provider = AiDriver::tryFrom((string) $this->option('provider'));

        if ($provider === null) {
            $this->error('Provedor não suportado.');

            return self::FAILURE;
        }

        return $this->runInUserTenant(function () use ($provider) {
            // secret() não ecoa a chave no terminal; --stdin serve para scripts.
            // Nunca aceitar a chave como argumento: ficaria no histórico e no ps.
            $key = $this->option('stdin')
                ? trim((string) stream_get_contents(STDIN))
                : trim((string) $this->secret('Cole a chave de API'));

            if (mb_strlen($key) < 20) {
                $this->error('Chave muito curta.');

                return self::FAILURE;
            }

            AiCredential::updateOrCreate(['provider' => $provider], [
                'api_key' => $key,
                'chat_model' => $this->option('chat-model'),
                'active' => true,
            ]);

            $this->info('Chave salva (final '.mb_substr($key, -4).').');

            return self::SUCCESS;
        });
    }
}
