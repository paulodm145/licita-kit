<?php

namespace App\Modules\Radar\Pncp;

use Carbon\CarbonInterface;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente da API pública de consultas do PNCP (sem autenticação).
 *
 * A API não tem busca por texto nem filtro de valor: esses filtros ficam no
 * RadarMatcher. Aqui só montamos as consultas aceitas pela API.
 */
class PncpClient
{
    private const PAGE_SIZE = 50;

    /**
     * Contratações com recebimento de propostas em aberto até $until
     * (GET /v1/contratacoes/proposta), percorrendo as páginas.
     *
     * @return Generator<int, PncpProcurement>
     */
    public function openForProposals(
        CarbonInterface $until,
        int $modality,
        ?string $uf = null,
        ?string $ibgeCode = null,
        ?int $maxPages = null,
    ): Generator {
        $maxPages ??= (int) config('radar.max_pages');

        for ($page = 1; $page <= $maxPages; $page++) {
            $body = $this->get('/v1/contratacoes/proposta', array_filter([
                'dataFinal' => $until->format('Ymd'),
                'codigoModalidadeContratacao' => $modality,
                'uf' => $uf,
                'codigoMunicipioIbge' => $ibgeCode,
                'pagina' => $page,
                'tamanhoPagina' => self::PAGE_SIZE,
            ], fn ($value) => $value !== null));

            foreach ($body['data'] ?? [] as $item) {
                if (isset($item['numeroControlePNCP'])) {
                    yield PncpProcurement::fromArray($item);
                }
            }

            $remaining = $body['paginasRestantes'] ?? 0;
            $totalPages = $body['totalPaginas'] ?? 0;

            if (empty($body['data']) || $remaining <= 0 || $page >= $totalPages) {
                return;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $uri, array $query): array
    {
        try {
            $response = Http::baseUrl(config('services.pncp.url'))
                ->timeout(30)
                ->acceptJson()
                ->retry(3, 2000, fn ($exception, $request) => $this->shouldRetry($exception), throw: false)
                ->get($uri, $query);
        } catch (ConnectionException $e) {
            throw new RuntimeException('O PNCP não respondeu.', previous: $e);
        }

        // 204 No Content: consulta válida sem registros.
        if ($response->status() === 204 || trim($response->body()) === '') {
            return ['data' => []];
        }

        if ($response->failed()) {
            throw new RuntimeException("O PNCP recusou a consulta ({$response->status()}).");
        }

        return $response->json() ?? ['data' => []];
    }

    private function shouldRetry(mixed $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        $status = $exception->response?->status();

        return $status === 429 || $status >= 500;
    }
}
