<?php

namespace App\Modules\Insight\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ai\TenantAi;
use App\Modules\Edital\EditalCatalog;
use App\Modules\Insight\Jobs\AnalyzeEditalRisksJob;
use App\Modules\Insight\Models\InsightReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiskAnalysisController extends Controller
{
    public function __construct(private EditalCatalog $editais) {}

    public function store(Request $request, int $document, TenantAi $ai): JsonResponse
    {
        $edital = $this->editais->find($document);
        abort_if($edital === null, 404);
        abort_unless($edital['status'] === 'ready', 422, 'O edital ainda não terminou de ser processado.');

        // Falha aqui, e não na fila, se a organização não cadastrou a chave de IA.
        $ai->credential();

        $report = InsightReport::create([
            'document_id' => $document,
            'user_id' => $request->user()->id,
            'status' => InsightReport::STATUS_PENDING,
        ]);

        AnalyzeEditalRisksJob::dispatch($report->id);

        return response()->json($report, 202);
    }

    public function show(int $document): JsonResponse
    {
        abort_if($this->editais->find($document) === null, 404);

        $report = InsightReport::where('document_id', $document)
            ->where('type', 'risk_analysis')
            ->latest('id')
            ->first();

        abort_if($report === null, 404, 'Nenhuma análise feita para este edital.');

        return response()->json($report);
    }
}
