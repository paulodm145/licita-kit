<?php

namespace App\Modules\Edital\Providers;

use App\Modules\Edital\Console\AnalyzeEdital;
use App\Modules\Edital\Console\ExtractPdfText;
use App\Modules\Edital\Console\IngestEdital;
use App\Modules\Edital\Console\SearchEdital;
use Illuminate\Support\ServiceProvider;

class EditalServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Os comandos do módulo ficam fora de app/Console/Commands, então o
        // Laravel não os descobre sozinho.
        if ($this->app->runningInConsole()) {
            $this->commands([
                AnalyzeEdital::class,
                ExtractPdfText::class,
                IngestEdital::class,
                SearchEdital::class,
            ]);
        }
    }
}
