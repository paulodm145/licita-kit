<?php

namespace App\Modules\Ai;

use App\Modules\Ai\Enums\AiDriver;
use Laravel\Ai\AiManager;

/**
 * Registra no Laravel AI SDK um provedor com a chave do tenant (BYOK).
 *
 * O nome inclui o tenant (tenant_{id}_{driver}). O SDK guarda instâncias de
 * provedor por nome, e um worker de fila vive por muitos jobs: com o nome por
 * tenant, a instância de um cliente nunca atende o job de outro. Por isso
 * também nunca alteramos ai.providers.openai em tempo de execução.
 *
 * Uso: $name = $provider->register(...); $agent->prompt($text, provider: $name);
 */
class TenantAiProvider
{
    public function __construct(private AiManager $ai) {}

    /**
     * @param  array<string, mixed>  $options  Configurações extras do provedor, como url ou models.
     */
    public function register(int|string $tenantId, AiDriver $driver, string $apiKey, array $options = []): string
    {
        $name = self::nameFor($tenantId, $driver);

        config(["ai.providers.{$name}" => [
            ...$options,
            'driver' => $driver->value,
            'key' => $apiKey,
        ]]);

        // A chave pode ter sido trocada desde o último job deste worker.
        $this->ai->forgetInstance($name);

        return $name;
    }

    public static function nameFor(int|string $tenantId, AiDriver $driver): string
    {
        return "tenant_{$tenantId}_{$driver->value}";
    }
}
