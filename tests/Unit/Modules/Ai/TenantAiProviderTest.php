<?php

namespace Tests\Unit\Modules\Ai;

use App\Modules\Ai\Enums\AiDriver;
use App\Modules\Ai\TenantAiProvider;
use Laravel\Ai\Ai;
use Tests\TestCase;

class TenantAiProviderTest extends TestCase
{
    public function test_registers_one_provider_per_tenant_with_its_own_key(): void
    {
        $providers = app(TenantAiProvider::class);

        $first = $providers->register(1, AiDriver::OpenAi, 'sk-tenant-1');
        $second = $providers->register(2, AiDriver::OpenAi, 'sk-tenant-2');

        $this->assertSame('tenant_1_openai', $first);
        $this->assertSame('tenant_2_openai', $second);
        $this->assertSame('sk-tenant-1', Ai::textProvider($first)->providerCredentials()['key']);
        $this->assertSame('sk-tenant-2', Ai::textProvider($second)->providerCredentials()['key']);
    }

    public function test_a_rotated_key_replaces_the_cached_instance(): void
    {
        $providers = app(TenantAiProvider::class);

        $name = $providers->register(1, AiDriver::OpenAi, 'sk-old');
        Ai::textProvider($name);

        $providers->register(1, AiDriver::OpenAi, 'sk-new');

        $this->assertSame('sk-new', Ai::textProvider($name)->providerCredentials()['key']);
    }

    public function test_never_touches_the_global_openai_provider(): void
    {
        $before = config('ai.providers.openai');

        app(TenantAiProvider::class)->register(1, AiDriver::OpenAi, 'sk-tenant-1');

        $this->assertSame($before, config('ai.providers.openai'));
    }
}
