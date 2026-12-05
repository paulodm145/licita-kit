<?php

namespace App\Modules\Tenancy\Providers;

use App\Modules\Tenancy\Console\CreateTenant;
use App\Modules\Tenancy\CurrentTenant;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    /**
     * Tenants ativos antes de cada job, para restaurar ao final. Necessário na
     * fila sync, em que o job roda dentro da própria requisição.
     *
     * @var array<int, Tenant|null>
     */
    private array $stack = [];

    public function register(): void
    {
        $this->app->singleton(CurrentTenant::class);
    }

    public function boot(): void
    {
        $this->propagateTenantToJobs();

        if ($this->app->runningInConsole()) {
            $this->commands([CreateTenant::class]);
        }
    }

    /**
     * Todo job despachado carrega o tenant de quem o despachou, e o worker
     * restaura esse tenant antes de executar o job.
     */
    private function propagateTenantToJobs(): void
    {
        Queue::createPayloadUsing(function (): array {
            $tenantId = $this->app->make(CurrentTenant::class)->id();

            return $tenantId === null ? [] : ['tenant_id' => $tenantId];
        });

        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            $current = $this->app->make(CurrentTenant::class);
            $this->stack[] = $current->get();

            $tenantId = $event->job->payload()['tenant_id'] ?? null;
            $current->set($tenantId === null ? null : Tenant::find($tenantId));
        });

        $restore = function (): void {
            if ($this->stack !== []) {
                $this->app->make(CurrentTenant::class)->set(array_pop($this->stack));
            }
        };

        Event::listen(JobProcessed::class, $restore);
        Event::listen(JobExceptionOccurred::class, $restore);
    }
}
