<?php

namespace Tests\Feature\Edital;

use App\Models\User;
use App\Modules\Ai\Models\AiCredential;
use App\Modules\Edital\Ai\Agents\HabilitationAnalyst;
use App\Modules\Edital\Models\Document;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

class HabilitationSearchToolTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_tool_embeds_with_the_tenant_key_and_stays_in_the_document(): void
    {
        // A consulta recebe o mesmo vetor dos trechos: similaridade 1.
        Embeddings::fake([[array_fill(0, 1536, 0.01)]]);
        $user = User::factory()->create();

        $result = app(CurrentTenant::class)->run($user->tenant, function () {
            AiCredential::create(['provider' => 'openai', 'api_key' => 'sk-'.str_repeat('x', 30)]);
            $vector = array_fill(0, 1536, 0.01);

            $mine = Document::create(['original_name' => 'a.pdf', 'storage_path' => 'a', 'status' => 'ready']);
            $other = Document::create(['original_name' => 'b.pdf', 'storage_path' => 'b', 'status' => 'ready']);
            $mine->chunks()->create(['content' => 'Certidão negativa de débitos', 'page' => 3, 'embedding' => $vector]);
            $other->chunks()->create(['content' => 'Outro edital', 'page' => 1, 'embedding' => $vector]);

            $tool = iterator_to_array((new HabilitationAnalyst($mine))->tools())[0];

            return $tool->handle(new Request(['query' => 'certidão negativa']));
        });

        $this->assertStringContainsString('Certidão negativa de débitos', $result);
        $this->assertStringNotContainsString('Outro edital', $result);
        $this->assertStringNotContainsString('"embedding"', $result);
        Embeddings::assertGenerated(fn ($prompt) => $prompt->provider->name() === "tenant_{$user->tenant_id}_openai");
    }
}
