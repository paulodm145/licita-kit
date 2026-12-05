<?php

namespace App\Modules\Edital\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ai\Exceptions\MissingAiCredentialException;
use App\Modules\Ai\TenantAi;
use App\Modules\Edital\Ai\Agents\HabilitationAnalyst;
use App\Modules\Edital\Services\EditalIngestor;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class EditalController extends Controller
{
    public function __construct(
        private EditalIngestor $ingestor,
        private CurrentTenant $currentTenant,
        private TenantAi $ai,
    ) {}

    /**
     * Recebe o PDF, indexa e devolve a lista de documentos de habilitação.
     *
     * É uma requisição longa de propósito: indexar e analisar leva algumas
     * dezenas de segundos, e num projeto de estudo isso vale a simplicidade de
     * ter um único endpoint. Em uso real esse trabalho iria para uma fila.
     */
    public function analyze(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'edital' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $file = $validated['edital'];
        $path = $file->store('tenants/'.$this->currentTenant->id().'/editais', 'local');

        // O caminho absoluto vem do próprio disco. A partir do Laravel 11 a raiz
        // do disco local é storage/app/private, e não storage/app, então montar
        // o caminho à mão aponta para um arquivo que não existe.
        $absolutePath = Storage::disk('local')->path($path);

        try {
            $document = $this->ingestor->ingest(
                path: $absolutePath,
                originalName: $file->getClientOriginalName(),
            );

            $response = HabilitationAnalyst::make(document: $document)
                ->prompt(
                    'Monte a lista de documentos de habilitação exigidos por este edital.',
                    provider: $this->ai->provider(),
                    model: $this->ai->chatModel(),
                );

            return response()->json([
                'document' => [
                    'id' => $document->id,
                    'name' => $document->original_name,
                    'pages' => $document->page_count,
                    'chunks' => $document->chunks()->count(),
                ],
                'documents' => $response['documents'] ?? [],
                'warnings' => $response['warnings'] ?? [],
            ]);
        } catch (MissingAiCredentialException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Falha ao analisar o edital', ['exception' => $e]);

            return response()->json([
                'message' => 'Não foi possível analisar o edital. Consulte os logs da aplicação.',
            ], 500);
        }
    }
}
