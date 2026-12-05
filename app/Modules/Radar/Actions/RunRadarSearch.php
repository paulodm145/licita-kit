<?php

namespace App\Modules\Radar\Actions;

use App\Modules\Radar\Models\RadarMatch;
use App\Modules\Radar\Models\RadarSearch;
use App\Modules\Radar\Notifications\NewEditaisFound;
use App\Modules\Radar\Pncp\PncpClient;
use App\Modules\Radar\Pncp\PncpProcurement;
use App\Modules\Radar\RadarMatcher;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Executa uma busca salva: consulta o PNCP, filtra, grava os editais novos e
 * avisa o dono da busca. Precisa rodar no tenant da busca.
 */
class RunRadarSearch
{
    public function __construct(
        private PncpClient $pncp,
        private RadarMatcher $matcher,
    ) {}

    /**
     * @return EloquentCollection<int, RadarMatch> editais novos desta execução
     */
    public function handle(RadarSearch $search): EloquentCollection
    {
        try {
            $found = $this->fetch($search);
            $new = $this->storeNew($search, $found);

            $search->forceFill(['last_run_at' => now(), 'last_error' => null])->save();
        } catch (Throwable $e) {
            $search->forceFill(['last_run_at' => now(), 'last_error' => $e->getMessage()])->save();

            throw $e;
        }

        if ($search->notify && $new->isNotEmpty()) {
            $search->user->notify(new NewEditaisFound($search, $new));
            RadarMatch::whereKey($new->modelKeys())->update(['notified_at' => now()]);
        }

        return $new;
    }

    /**
     * @return Collection<string, PncpProcurement> indexado pelo número de controle
     */
    private function fetch(RadarSearch $search): Collection
    {
        $until = now('America/Sao_Paulo')->addDays($search->lookahead_days);
        $found = collect();

        foreach ($search->modalities as $modality) {
            foreach ($this->locations($search) as [$uf, $ibgeCode]) {
                foreach ($this->pncp->openForProposals($until, (int) $modality, $uf, $ibgeCode) as $procurement) {
                    if ($this->matcher->matches($search, $procurement)) {
                        $found->put($procurement->controlNumber, $procurement);
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Combinações de local para a API: por município, por UF ou o Brasil todo.
     *
     * @return array<int, array{0: ?string, 1: ?string}>
     */
    private function locations(RadarSearch $search): array
    {
        if (! empty($search->municipality_codes)) {
            return array_map(fn ($code) => [null, (string) $code], $search->municipality_codes);
        }

        if (! empty($search->ufs)) {
            return array_map(fn ($uf) => [strtoupper($uf), null], $search->ufs);
        }

        return [[null, null]];
    }

    /**
     * @param  Collection<string, PncpProcurement>  $found
     * @return EloquentCollection<int, RadarMatch>
     */
    private function storeNew(RadarSearch $search, Collection $found): EloquentCollection
    {
        if ($found->isEmpty()) {
            return new EloquentCollection;
        }

        $known = RadarMatch::where('radar_search_id', $search->id)
            ->whereIn('control_number', $found->keys())
            ->pluck('control_number')
            ->all();

        $created = $found->except($known)->values()->map(fn (PncpProcurement $p) => RadarMatch::create([
            'radar_search_id' => $search->id,
            'control_number' => $p->controlNumber,
            'title' => $p->title,
            'organization' => $p->organization,
            'uf' => $p->uf,
            'city' => $p->city,
            'modality' => $p->modality,
            'estimated_value' => $p->estimatedValue,
            'proposals_open_at' => $p->proposalsOpenAt,
            'proposals_close_at' => $p->proposalsCloseAt,
            'source_url' => $p->sourceUrl,
            'pncp_url' => $p->pncpUrl,
            'payload' => $p->raw,
        ]));

        return (new EloquentCollection($created->all()))->sortBy('proposals_close_at')->values();
    }
}
