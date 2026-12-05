<?php

namespace Tests\Unit\Modules\Edital;

use App\Modules\Edital\Support\ClauseDetector;
use PHPUnit\Framework\TestCase;

class ClauseDetectorTest extends TestCase
{
    public function test_detects_numbered_items_and_written_clauses(): void
    {
        $text = <<<'TXT'
        9. DA HABILITAÇÃO
        9.4 Qualificação técnica:
           9.4.1 - Atestado de capacidade técnica emitido por pessoa jurídica.
        9.4.2) Declaração de que possui equipe.
        CLÁUSULA QUINTA - DO PAGAMENTO
        TXT;

        $this->assertSame(['9', '9.4', '9.4.1', '9.4.2', 'CLÁUSULA QUINTA'], (new ClauseDetector)->all($text));
    }

    public function test_ignores_years_values_and_dates(): void
    {
        $text = <<<'TXT'
        2026 foi o ano de publicação.
        1.200,00 (mil e duzentos reais)
        10/12/2026 às 9h
        123 servidores
        TXT;

        $this->assertSame([], (new ClauseDetector)->all($text));
    }

    public function test_last_and_first(): void
    {
        $detector = new ClauseDetector;
        $text = "5.1 Primeiro\ntexto\n5.2 Segundo\nmais texto";

        $this->assertSame('5.1', $detector->firstIn($text));
        $this->assertSame('5.2', $detector->lastIn($text));
        $this->assertNull($detector->lastIn('sem numeração'));
    }
}
