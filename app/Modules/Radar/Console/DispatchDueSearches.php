<?php

namespace App\Modules\Radar\Console;

use App\Modules\Radar\Jobs\RunRadarSearchJob;
use App\Modules\Radar\Models\RadarSearch;
use App\Modules\Tenancy\CurrentTenant;
use App\Modules\Tenancy\Scopes\TenantScope;
use Illuminate\Console\Command;

class DispatchDueSearches extends Command
{
    protected $signature = 'radar:dispatch-due';

    protected $description = 'Enfileira as buscas de editais cuja hora chegou (rodado pelo agendador)';

    public function handle(CurrentTenant $current): int
    {
        // Comando de sistema: percorre todos os tenants, cada job no seu tenant.
        $due = RadarSearch::withoutGlobalScope(TenantScope::class)
            ->with('tenant')
            ->where('active', true)
            ->where('next_run_at', '<=', now())
            ->get();

        foreach ($due as $search) {
            if (! $search->tenant?->isActive()) {
                continue;
            }

            $current->run($search->tenant, function () use ($search) {
                RunRadarSearchJob::dispatch($search->id);
            });

            // Agenda a próxima antes do job rodar, para não enfileirar duas vezes.
            $search->forceFill(['next_run_at' => $search->nextRunAfter(now())])->saveQuietly();
        }

        $this->info("{$due->count()} busca(s) enfileirada(s).");

        return self::SUCCESS;
    }
}
