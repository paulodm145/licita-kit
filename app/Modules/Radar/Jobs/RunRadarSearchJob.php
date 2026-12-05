<?php

namespace App\Modules\Radar\Jobs;

use App\Modules\Radar\Actions\RunRadarSearch;
use App\Modules\Radar\Models\RadarSearch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Roda no tenant de quem despachou (propagado pela camada de tenancy).
 */
class RunRadarSearchJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 2;

    public int $backoff = 300;

    public int $uniqueFor = 3600;

    public function __construct(public int $searchId) {}

    public function uniqueId(): string
    {
        return (string) $this->searchId;
    }

    public function handle(RunRadarSearch $run): void
    {
        $search = RadarSearch::find($this->searchId);

        if ($search === null || ! $search->active) {
            return;
        }

        $run->handle($search);
    }
}
