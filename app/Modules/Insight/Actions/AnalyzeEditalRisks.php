<?php

namespace App\Modules\Insight\Actions;

use App\Modules\Ai\TenantAi;
use App\Modules\Edital\EditalCatalog;
use App\Modules\Insight\Ai\Agents\EditalRiskAnalyst;
use App\Modules\Insight\Citations\CitationVerifier;
use App\Modules\Insight\Models\InsightReport;

/**
 * Roda o agente e mantém só o que tem prova no texto do edital.
 */
class AnalyzeEditalRisks
{
    private const SEVERITY_ORDER = ['alta' => 0, 'media' => 1, 'baixa' => 2];

    public function __construct(
        private TenantAi $ai,
        private EditalCatalog $editais,
        private CitationVerifier $verifier,
    ) {}

    public function handle(InsightReport $report): InsightReport
    {
        $report->update(['status' => InsightReport::STATUS_RUNNING, 'error' => null]);

        $response = EditalRiskAnalyst::make(documentId: $report->document_id)->prompt(
            'Faça a varredura de pontos de atenção deste edital.',
            provider: $this->ai->provider(),
            model: $this->ai->chatModel(),
        );

        $pages = $this->editais->pageTexts($report->document_id);
        [$items, $discarded] = $this->verifiedItems($pages, $response['items'] ?? []);

        $report->update([
            'status' => InsightReport::STATUS_DONE,
            'discarded_count' => $discarded,
            'result' => [
                'items' => $items,
                'inexequibility' => $this->verifiedRule($pages, $response['inexequibility'] ?? null),
                'warnings' => $response['warnings'] ?? [],
                'disclaimer' => 'Apoio à decisão gerado por IA, com trechos conferidos no texto do edital. Não substitui a leitura integral nem orientação jurídica.',
            ],
        ]);

        return $report;
    }

    /**
     * @param  array<int, string>  $pages
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    private function verifiedItems(array $pages, array $items): array
    {
        $kept = [];

        foreach ($items as $item) {
            $citation = $this->verifier->verify($pages, (string) ($item['evidence'] ?? ''), $item['page'] ?? null);

            if ($citation === null) {
                continue;
            }

            // Página e item vêm do texto, não da IA.
            $kept[] = [...$item, 'page' => $citation['page'], 'clause' => $citation['clause']];
        }

        usort($kept, fn ($a, $b) => (self::SEVERITY_ORDER[$a['severity']] ?? 3) <=> (self::SEVERITY_ORDER[$b['severity']] ?? 3));

        return [$kept, count($items) - count($kept)];
    }

    /**
     * @param  array<int, string>  $pages
     * @param  array<string, mixed>|null  $rule
     * @return array<string, mixed>|null
     */
    private function verifiedRule(array $pages, ?array $rule): ?array
    {
        if ($rule === null || empty($rule['found'])) {
            return null;
        }

        $citation = $this->verifier->verify($pages, (string) $rule['evidence'], $rule['page'] ?? null);

        return $citation === null ? null : [...$rule, 'page' => $citation['page'], 'clause' => $citation['clause']];
    }
}
