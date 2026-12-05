<?php

namespace App\Modules\Edital;

use App\Modules\Edital\Ai\Tools\EditalSearchTool;
use App\Modules\Edital\Models\Document;
use Laravel\Ai\Tools\SimilaritySearch;

/**
 * Interface pública do módulo Edital para outros módulos (Insight, Pricing).
 * Sempre no tenant atual: o escopo dos models garante o isolamento.
 */
class EditalCatalog
{
    /**
     * @return array{id: int, name: string, pages: ?int, status: string}|null
     */
    public function find(int $documentId): ?array
    {
        $document = Document::find($documentId);

        return $document === null ? null : [
            'id' => $document->id,
            'name' => $document->original_name,
            'pages' => $document->page_count,
            'status' => $document->status,
        ];
    }

    /**
     * Texto de cada página, indexado a partir de 1.
     *
     * @return array<int, string>
     */
    public function pageTexts(int $documentId): array
    {
        $text = (string) Document::whereKey($documentId)->value('extracted_text');
        $pages = explode("\f", $text);

        return array_combine(range(1, count($pages)), $pages);
    }

    public function searchTool(int $documentId): SimilaritySearch
    {
        return EditalSearchTool::for($documentId);
    }
}
