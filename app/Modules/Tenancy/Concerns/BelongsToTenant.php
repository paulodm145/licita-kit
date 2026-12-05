<?php

namespace App\Modules\Tenancy\Concerns;

use App\Modules\Tenancy\CurrentTenant;
use App\Modules\Tenancy\Exceptions\MissingTenantException;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model que pertence a um tenant: toda tabela com este trait tem tenant_id.
 *
 * - consultas Eloquent ficam limitadas ao tenant atual (TenantScope);
 * - tenant_id é preenchido na criação com o tenant atual;
 * - gravar sem tenant ativo lança exceção em vez de criar registro órfão.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model): void {
            if (! empty($model->tenant_id)) {
                return;
            }

            $tenantId = app(CurrentTenant::class)->id();

            if ($tenantId === null) {
                throw MissingTenantException::forModel($model::class);
            }

            $model->tenant_id = $tenantId;
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
