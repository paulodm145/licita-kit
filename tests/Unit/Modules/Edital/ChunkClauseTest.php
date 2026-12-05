<?php

namespace Tests\Unit\Modules\Edital;

use App\Modules\Edital\Services\EditalIngestor;
use Tests\TestCase;

class ChunkClauseTest extends TestCase
{
    public function test_chunks_keep_the_clause_across_paragraphs_and_pages(): void
    {
        $pages = [
            "9.4 Qualificação técnica\n\n9.4.1 Atestado de capacidade técnica.",
            "Continuação do atestado na página seguinte, com mais requisitos.\n\n10. DA PROPOSTA",
        ];

        $chunks = app(EditalIngestor::class)->splitIntoChunks($pages);

        $this->assertSame([1, 2], array_column($chunks, 'page'));
        $this->assertSame('9.4', $chunks[0]['clause']);
        $this->assertSame('9.4.1', $chunks[1]['clause'], 'a página 2 continua o item 9.4.1');
    }
}
