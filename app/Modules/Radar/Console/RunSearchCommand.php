<?php

namespace App\Modules\Radar\Console;

use App\Modules\Radar\Actions\RunRadarSearch;
use App\Modules\Radar\Models\RadarSearch;
use App\Modules\Tenancy\CurrentTenant;
use App\Modules\Tenancy\Scopes\TenantScope;
use Illuminate\Console\Command;

class RunSearchCommand extends Command
{
    protected $signature = 'radar:run {id : ID da busca}';

    protected $description = 'Executa uma busca de editais agora, sem fila';

    public function handle(CurrentTenant $current, RunRadarSearch $run): int
    {
        $search = RadarSearch::withoutGlobalScope(TenantScope::class)->with('tenant')->find($this->argument('id'));

        if ($search === null) {
            $this->error('Busca não encontrada.');

            return self::FAILURE;
        }

        $new = $current->run($search->tenant, fn () => $run->handle($search));

        $this->info("{$new->count()} edital(is) novo(s).");

        foreach ($new as $match) {
            $this->line("- {$match->title} ({$match->city}/{$match->uf})");
        }

        return self::SUCCESS;
    }
}
