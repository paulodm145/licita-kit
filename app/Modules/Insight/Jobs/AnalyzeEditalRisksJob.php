<?php

namespace App\Modules\Insight\Jobs;

use App\Models\User;
use App\Modules\Edital\EditalCatalog;
use App\Modules\Insight\Actions\AnalyzeEditalRisks;
use App\Modules\Insight\Models\InsightReport;
use App\Modules\Insight\Notifications\RiskAnalysisReady;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeEditalRisksJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $reportId)
    {
        $this->onQueue('ai');
    }

    public function handle(AnalyzeEditalRisks $analyze, EditalCatalog $editais): void
    {
        $report = InsightReport::find($this->reportId);

        if ($report === null) {
            return;
        }

        $analyze->handle($report);

        $user = $report->user_id ? User::find($report->user_id) : null;
        $user?->notify(new RiskAnalysisReady($report, $editais->find($report->document_id)['name'] ?? 'edital'));
    }

    public function failed(Throwable $e): void
    {
        Log::warning('Falha na análise de pontos de atenção', ['report' => $this->reportId, 'error' => $e->getMessage()]);

        InsightReport::whereKey($this->reportId)->update([
            'status' => InsightReport::STATUS_FAILED,
            'error' => 'Não foi possível concluir a análise. Tente novamente em alguns minutos.',
        ]);
    }
}
