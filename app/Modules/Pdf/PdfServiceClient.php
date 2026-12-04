<?php

namespace App\Modules\Pdf;

use App\Modules\Pdf\Data\PageAnalysis;
use App\Modules\Pdf\Exceptions\PdfServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Cliente do pdf-service. Os caminhos enviados são relativos ao disco privado
 * (storage/app/private), que o serviço monta como somente leitura.
 */
class PdfServiceClient
{
    public function analyzePages(string $relativePath): PageAnalysis
    {
        return PageAnalysis::fromArray($this->post('/pages', ['path' => $relativePath]));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(string $uri, array $payload): array
    {
        try {
            $response = $this->request()->post($uri, $payload);
        } catch (ConnectionException $e) {
            throw new PdfServiceException('O pdf-service não respondeu.', previous: $e);
        }

        if ($response->failed()) {
            throw new PdfServiceException(
                "O pdf-service recusou a requisição ({$response->status()}): "
                .($response->json('detail') ?? 'sem detalhe'),
            );
        }

        return $response->json();
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(config('services.pdf_service.url'))
            ->timeout(config('services.pdf_service.timeout'))
            ->acceptJson()
            ->retry(2, 500, throw: false);
    }
}
