<?php

namespace App\Modules\Radar\Notifications;

use App\Models\User;
use App\Modules\Notifications\Notifications\AlertContent;
use App\Modules\Notifications\Notifications\AlertNotification;
use App\Modules\Radar\Models\RadarMatch;
use App\Modules\Radar\Models\RadarSearch;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

class NewEditaisFound extends AlertNotification
{
    /**
     * @param  Collection<int, RadarMatch>  $matches
     */
    public function __construct(
        public RadarSearch $search,
        public Collection $matches,
    ) {}

    public function content(User $notifiable): AlertContent
    {
        $max = (int) config('radar.alert_max_items');
        $count = $this->matches->count();

        $lines = $this->matches->take($max)->map(fn (RadarMatch $match) => $this->line($match))->all();

        if ($count > $max) {
            $lines[] = '… e mais '.($count - $max).' no licita-kit.';
        }

        $first = $this->matches->first();

        return new AlertContent(
            title: ($count === 1 ? '1 edital novo' : "{$count} editais novos").": {$this->search->name}",
            lines: $lines,
            actionText: $count === 1 ? 'Ver edital' : 'Ver editais',
            actionUrl: $count === 1 ? ($first->pncp_url ?? $first->source_url) : url('/'),
            priority: 4,
            tags: ['memo'],
        );
    }

    private function line(RadarMatch $match): string
    {
        $parts = array_filter([
            '• '.str($match->title)->limit(140)->toString(),
            trim(($match->organization ?? '').' '.($match->city ? "({$match->city}/{$match->uf})" : '')),
            $match->estimated_value !== null
                ? 'Estimado: '.Number::currency((float) $match->estimated_value, 'BRL', 'pt_BR')
                : 'Valor estimado não informado',
            $match->proposals_close_at
                ? 'Propostas até '.$match->proposals_close_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i')
                : null,
            $match->pncp_url,
        ]);

        return implode("\n  ", $parts);
    }
}
