<?php

namespace App\Modules\Radar\Console;

use App\Models\User;
use App\Modules\Radar\Enums\PncpModality;
use App\Modules\Radar\Models\RadarSearch;
use App\Modules\Radar\Rules\ValidSchedule;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class AddSearchCommand extends Command
{
    protected $signature = 'radar:add
        {email : Dono da busca, que recebe os alertas}
        {name : Nome da busca}
        {--keyword=* : Palavra ou expressão (basta uma aparecer no objeto)}
        {--exclude=* : Palavra que descarta o edital}
        {--uf=* : UF, por exemplo ES}
        {--city=* : Código IBGE do município (7 dígitos)}
        {--modality=* : Código da modalidade no PNCP (padrão: 6, 4 e 8)}
        {--min= : Valor estimado mínimo}
        {--max= : Valor estimado máximo}
        {--days=30 : Propostas abertas até hoje + N dias}
        {--schedule=0 8,14 * * * : Agenda em cron, no horário de Brasília}';

    protected $description = 'Cria uma busca de editais no PNCP com filtros e agenda';

    public function handle(CurrentTenant $current): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Usuário não encontrado.');

            return self::FAILURE;
        }

        $schedule = $this->option('schedule');
        $validator = Validator::make(['schedule' => $schedule], ['schedule' => [new ValidSchedule]]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('schedule'));

            return self::FAILURE;
        }

        $search = $current->run($user->tenant, fn () => RadarSearch::create([
            'user_id' => $user->id,
            'name' => $this->argument('name'),
            'keywords' => $this->option('keyword'),
            'excluded_keywords' => $this->option('exclude'),
            'ufs' => array_map('strtoupper', $this->option('uf')),
            'municipality_codes' => $this->option('city'),
            'modalities' => array_map('intval', $this->option('modality')) ?: PncpModality::defaults(),
            'min_value' => $this->option('min'),
            'max_value' => $this->option('max'),
            'lookahead_days' => (int) $this->option('days'),
            'schedule' => $schedule,
        ]));

        $this->info("Busca #{$search->id} criada. Próxima execução: "
            .$search->next_run_at->timezone(config('radar.timezone'))->format('d/m/Y H:i'));

        return self::SUCCESS;
    }
}
