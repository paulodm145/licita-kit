<?php

namespace App\Modules\Ai;

use App\Modules\Ai\Exceptions\MissingAiCredentialException;
use App\Modules\Ai\Models\AiCredential;
use App\Modules\Tenancy\CurrentTenant;
use Laravel\Ai\Embeddings;

/**
 * Interface pública do módulo Ai: toda chamada de IA feita em nome de um
 * tenant passa por aqui, com a chave do próprio tenant.
 */
class TenantAi
{
    private const EMBEDDING_TIMEOUT = 120;

    public function __construct(
        private CurrentTenant $currentTenant,
        private TenantAiProvider $providers,
    ) {}

    public function credential(): AiCredential
    {
        $credential = AiCredential::where('active', true)->orderBy('id')->first();

        if ($credential === null) {
            throw new MissingAiCredentialException;
        }

        return $credential;
    }

    /**
     * Nome do provedor registrado com a chave do tenant, para passar em
     * $agent->prompt(provider: ...).
     */
    public function provider(): string
    {
        $credential = $this->credential();

        return $this->providers->register($this->currentTenant->id(), $credential->provider, $credential->api_key);
    }

    public function chatModel(): ?string
    {
        return $this->credential()->chat_model;
    }

    /**
     * Gera embeddings com a chave do tenant.
     *
     * @param  string[]  $inputs
     * @param  bool  $cache  Use só para texto público (editais). Documentos do cofre não usam cache.
     * @return array<int, array<int, float>>
     */
    public function embed(array $inputs, bool $cache = false): array
    {
        $credential = $this->credential();
        $provider = $this->providers->register($this->currentTenant->id(), $credential->provider, $credential->api_key);

        $pending = Embeddings::for($inputs)
            ->dimensions($credential->embedding_dimensions)
            ->timeout(self::EMBEDDING_TIMEOUT);

        if ($cache) {
            $pending->cache();
        }

        return $pending->generate($provider, $credential->embedding_model)->embeddings;
    }
}
