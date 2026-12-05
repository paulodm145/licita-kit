<?php

namespace Tests\Feature\Ai;

use App\Models\User;
use App\Modules\Ai\Exceptions\MissingAiCredentialException;
use App\Modules\Ai\Models\AiCredential;
use App\Modules\Ai\TenantAi;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Ai;
use Laravel\Ai\Embeddings;
use Tests\TestCase;

class AiCredentialTest extends TestCase
{
    use RefreshDatabase;

    private string $key = 'sk-proj-abcdefghijklmnopqrstuvwxyz1234';

    public function test_key_is_encrypted_at_rest_and_never_serialized(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->putJson('/ai-credentials/openai', ['api_key' => $this->key])
            ->assertOk()
            ->assertJsonMissingPath('api_key')
            ->assertJsonPath('key_hint', '1234');

        $stored = DB::table('ai_credentials')->value('api_key');
        $this->assertStringNotContainsString($this->key, $stored);

        $this->actingAs($user)->getJson('/ai-credentials')
            ->assertOk()
            ->assertDontSee($this->key);
    }

    public function test_each_tenant_uses_its_own_key(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $current = app(CurrentTenant::class);

        $current->run($a->tenant, fn () => AiCredential::create(['provider' => 'openai', 'api_key' => 'sk-a-'.str_repeat('a', 20)]));
        $current->run($b->tenant, fn () => AiCredential::create(['provider' => 'openai', 'api_key' => 'sk-b-'.str_repeat('b', 20)]));

        $keyA = $current->run($a->tenant, fn () => Ai::textProvider(app(TenantAi::class)->provider())->providerCredentials()['key']);
        $keyB = $current->run($b->tenant, fn () => Ai::textProvider(app(TenantAi::class)->provider())->providerCredentials()['key']);

        $this->assertStringStartsWith('sk-a-', $keyA);
        $this->assertStringStartsWith('sk-b-', $keyB);
    }

    public function test_without_a_key_ai_calls_fail_with_a_clear_message(): void
    {
        $user = User::factory()->create();

        $this->expectException(MissingAiCredentialException::class);

        app(CurrentTenant::class)->run($user->tenant, fn () => app(TenantAi::class)->embed(['teste']));
    }

    public function test_embeddings_go_through_the_tenant_provider(): void
    {
        Embeddings::fake();
        $user = User::factory()->create();

        $vectors = app(CurrentTenant::class)->run($user->tenant, function () {
            AiCredential::create(['provider' => 'openai', 'api_key' => $this->key]);

            return app(TenantAi::class)->embed(['arbitragem esportiva']);
        });

        $this->assertCount(1, $vectors);
        $this->assertCount(1536, $vectors[0]);
        Embeddings::assertGenerated(fn ($prompt) => $prompt->provider->name() === "tenant_{$user->tenant_id}_openai");
    }
}
