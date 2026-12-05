<?php

namespace App\Modules\Edital\Ai\Tools;

use App\Modules\Ai\TenantAi;
use App\Modules\Edital\Models\DocumentChunk;
use Illuminate\Support\Arr;
use Laravel\Ai\Tools\SimilaritySearch;

/**
 * Busca semântica num edital, com a chave de IA do tenant.
 *
 * O SimilaritySearch::usingModel() do SDK geraria o embedding da consulta com
 * o provedor padrão da aplicação, que não existe (BYOK).
 */
class EditalSearchTool
{
    public static function for(int $documentId, float $minSimilarity = 0.15, int $limit = 8): SimilaritySearch
    {
        return (new SimilaritySearch(using: function (string $query) use ($documentId, $minSimilarity, $limit) {
            $vector = app(TenantAi::class)->embed([$query], cache: true)[0];

            return DocumentChunk::query()
                ->where('document_id', $documentId)
                ->whereVectorSimilarTo('embedding', $vector, minSimilarity: $minSimilarity)
                ->limit($limit)
                ->get()
                ->map(fn (DocumentChunk $chunk) => Arr::only($chunk->toArray(), ['page', 'clause', 'content']));
        }))->withDescription(
            'Busca trechos do edital por similaridade semântica. Recebe uma consulta em linguagem '
            .'natural e devolve os trechos mais próximos, com a página e o item (clause) de cada um.'
        );
    }
}
