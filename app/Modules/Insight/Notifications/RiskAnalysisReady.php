<?php

namespace App\Modules\Insight\Notifications;

use App\Models\User;
use App\Modules\Insight\Models\InsightReport;
use App\Modules\Notifications\Notifications\AlertContent;
use App\Modules\Notifications\Notifications\AlertNotification;

class RiskAnalysisReady extends AlertNotification
{
    public function __construct(public InsightReport $report, public string $editalName) {}

    public function content(User $notifiable): AlertContent
    {
        $items = collect($this->report->result['items'] ?? []);
        $high = $items->where('severity', 'alta')->count();

        $lines = ["Edital: {$this->editalName}", "{$items->count()} ponto(s) de atenção, {$high} de severidade alta."];

        foreach ($items->where('severity', 'alta')->take(5) as $item) {
            $where = trim(($item['clause'] ? "item {$item['clause']}, " : '')."p. {$item['page']}");
            $lines[] = "• {$item['title']} ({$where})";
        }

        return new AlertContent(
            title: 'Análise do edital pronta',
            lines: $lines,
            actionText: 'Ver análise',
            actionUrl: url('/'),
            priority: $high > 0 ? 4 : 3,
            tags: ['mag'],
        );
    }
}
