<?php

namespace Tests\Unit\Modules\Insight;

use App\Modules\Edital\Support\ClauseDetector;
use App\Modules\Insight\Citations\CitationVerifier;
use PHPUnit\Framework\TestCase;

class CitationVerifierTest extends TestCase
{
    private CitationVerifier $verifier;

    /** @var array<int, string> */
    private array $pages;

    protected function setUp(): void
    {
        $this->verifier = new CitationVerifier(new ClauseDetector);
        $this->pages = [
            1 => "1. DO OBJETO\n1.1 Contratação de serviços de arbitragem esportiva.",
            2 => "8. DA ACEITABILIDADE\n8.3 Será considerada inexequível a proposta com valor\ninferior a 50% (cinquenta por cento) do valor orçado pela Adminis-\ntração, após diligência.",
            3 => 'Continuação: o licitante terá prazo de 2 (duas) horas para comprovar a exequibilidade.',
        ];
    }

    public function test_finds_literal_quotes_with_case_accents_and_line_breaks(): void
    {
        $result = $this->verifier->verify(
            $this->pages,
            'Será considerada INEXEQUÍVEL a proposta com valor inferior a 50% (cinquenta por cento) do valor orçado pela Administração',
            2,
        );

        $this->assertSame(['page' => 2, 'clause' => '8.3'], $result);
    }

    public function test_corrects_a_wrong_page_and_inherits_the_clause_from_previous_pages(): void
    {
        $result = $this->verifier->verify($this->pages, 'o licitante terá prazo de 2 (duas) horas para comprovar a exequibilidade', 2);

        $this->assertSame(['page' => 3, 'clause' => '8.3'], $result);
    }

    public function test_accepts_ellipsis_only_when_every_fragment_exists_in_order(): void
    {
        $this->assertNotNull($this->verifier->verify($this->pages, 'Será considerada inexequível a proposta ... do valor orçado pela Administração'));
        $this->assertNull($this->verifier->verify($this->pages, 'do valor orçado pela Administração ... Será considerada inexequível a proposta'));
    }

    public function test_rejects_invented_or_too_short_quotes(): void
    {
        $this->assertNull($this->verifier->verify($this->pages, 'A proposta inferior a 30% será desclassificada sumariamente'));
        $this->assertNull($this->verifier->verify($this->pages, 'arbitragem'));
    }
}
