<?php

namespace Tests\Feature\Insight;

use App\Models\User;
use App\Modules\Ai\Models\AiCredential;
use App\Modules\Edital\Models\Document;
use App\Modules\Insight\Ai\Agents\EditalRiskAnalyst;
use App\Modules\Insight\Models\InsightReport;
use App\Modules\Insight\Notifications\RiskAnalysisReady;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RiskAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Document $document;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->document = app(CurrentTenant::class)->run($this->user->tenant, function () {
            AiCredential::create(['provider' => 'openai', 'api_key' => 'sk-'.str_repeat('k', 30)]);

            return Document::create([
                'original_name' => 'pregao-053-2026.pdf', 'storage_path' => 'x', 'status' => 'ready', 'page_count' => 2,
                'extracted_text' => "8. DA ACEITABILIDADE\n8.3 Será considerada inexequível a proposta inferior a 50% (cinquenta por cento) do valor orçado.\f"
                    ."12. DAS SANÇÕES\n12.1 Multa de 20% (vinte por cento) sobre o valor do contrato em caso de atraso superior a 5 dias.",
            ]);
        });
    }

    private function fakeAgent(): void
    {
        EditalRiskAnalyst::fake([[
            'items' => [
                [
                    'category' => 'penalidades_garantias', 'title' => 'Multa alta por atraso', 'detail' => 'd', 'action' => 'a',
                    'evidence' => 'Multa de 20% (vinte por cento) sobre o valor do contrato em caso de atraso',
                    'page' => 1, 'clause' => '99', 'severity' => 'media',
                ],
                [
                    'category' => 'inexequibilidade', 'title' => 'Critério de inexequibilidade', 'detail' => 'd', 'action' => 'a',
                    'evidence' => 'Será considerada inexequível a proposta inferior a 50% (cinquenta por cento) do valor orçado',
                    'page' => 1, 'clause' => '8.3', 'severity' => 'alta',
                ],
                [
                    'category' => 'outros', 'title' => 'Inventado', 'detail' => 'd', 'action' => 'a',
                    'evidence' => 'Exige-se visita técnica obrigatória com engenheiro civil registrado no CREA',
                    'page' => 2, 'clause' => '1', 'severity' => 'alta',
                ],
            ],
            'inexequibility' => [
                'found' => true, 'threshold_percent' => 50,
                'evidence' => 'Será considerada inexequível a proposta inferior a 50% (cinquenta por cento) do valor orçado', 'page' => 1,
            ],
            'warnings' => [],
        ]]);
    }

    public function test_keeps_only_verified_points_with_real_page_and_clause(): void
    {
        Notification::fake();
        $this->fakeAgent();

        $this->actingAs($this->user)
            ->postJson("/insight/editais/{$this->document->id}/risk-analysis")
            ->assertAccepted();

        $report = app(CurrentTenant::class)->run($this->user->tenant, fn () => InsightReport::first());

        $this->assertSame(InsightReport::STATUS_DONE, $report->status);
        $this->assertSame(1, $report->discarded_count, 'a citação inventada é descartada');

        [$first, $second] = $report->result['items'];
        $this->assertSame('alta', $first['severity'], 'severidade alta primeiro');
        $this->assertSame(['8.3', 1], [$first['clause'], $first['page']]);
        $this->assertSame(['12.1', 2], [$second['clause'], $second['page']], 'página e item corrigidos pelo texto');
        $this->assertSame(50, $report->result['inexequibility']['threshold_percent']);

        Notification::assertSentTo($this->user, RiskAnalysisReady::class);
        EditalRiskAnalyst::assertPrompted(fn ($prompt) => $prompt->provider->name() === "tenant_{$this->user->tenant_id}_openai");

        $this->actingAs($this->user)
            ->getJson("/insight/editais/{$this->document->id}/risk-analysis")
            ->assertOk()
            ->assertJsonPath('result.items.0.clause', '8.3');
    }

    public function test_other_tenants_cannot_analyze_or_read_the_edital(): void
    {
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->postJson("/insight/editais/{$this->document->id}/risk-analysis")->assertNotFound();
        $this->actingAs($intruder)->getJson("/insight/editais/{$this->document->id}/risk-analysis")->assertNotFound();
    }

    public function test_requires_an_ai_key(): void
    {
        app(CurrentTenant::class)->run($this->user->tenant, fn () => AiCredential::query()->delete());

        $this->actingAs($this->user)
            ->postJson("/insight/editais/{$this->document->id}/risk-analysis")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cadastre a chave de IA da sua organização antes de analisar editais.');
    }
}
