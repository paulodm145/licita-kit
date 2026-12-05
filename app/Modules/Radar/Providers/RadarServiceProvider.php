<?php

namespace App\Modules\Radar\Providers;

use App\Modules\Radar\Console\AddSearchCommand;
use App\Modules\Radar\Console\DispatchDueSearches;
use App\Modules\Radar\Console\RunSearchCommand;
use App\Modules\Radar\Models\RadarMatch;
use App\Modules\Radar\Models\RadarSearch;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class RadarServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Route model binding passa pelo escopo do tenant: ID de outro tenant dá 404.
        Route::model('search', RadarSearch::class);
        Route::model('match', RadarMatch::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                AddSearchCommand::class,
                DispatchDueSearches::class,
                RunSearchCommand::class,
            ]);
        }
    }
}
