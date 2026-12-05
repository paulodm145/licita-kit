<?php

namespace Tests\Fixtures;

/**
 * Registros no formato da API de consultas do PNCP, para os testes do radar.
 */
class PncpFixtures
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function procurement(array $overrides = []): array
    {
        return array_replace_recursive([
            'numeroControlePNCP' => '27167477000112-1-000053/2026',
            'anoCompra' => 2026,
            'sequencialCompra' => 53,
            'objetoCompra' => 'Contratação de empresa para prestação de serviços de arbitragem esportiva para os jogos municipais',
            'informacaoComplementar' => null,
            'valorTotalEstimado' => 185000.0,
            'dataAberturaProposta' => '2026-12-01T08:00:00',
            'dataEncerramentoProposta' => '2026-12-18T09:00:00',
            'modalidadeId' => 6,
            'modalidadeNome' => 'Pregão - Eletrônico',
            'linkSistemaOrigem' => 'https://www.portaldecompraspublicas.com.br/processos/es/exemplo',
            'orgaoEntidade' => ['cnpj' => '27167477000112', 'razaoSocial' => 'MUNICIPIO DE SAO MATEUS'],
            'unidadeOrgao' => ['ufSigla' => 'ES', 'municipioNome' => 'São Mateus', 'codigoIbge' => '3204906'],
        ], $overrides);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public static function page(array $items, int $page = 1, int $totalPages = 1): array
    {
        return [
            'data' => $items,
            'totalRegistros' => count($items),
            'totalPaginas' => $totalPages,
            'numeroPagina' => $page,
            'paginasRestantes' => $totalPages - $page,
            'empty' => $items === [],
        ];
    }
}
