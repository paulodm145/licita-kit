<?php

namespace App\Modules\Tenancy\Scopes;

use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limita as consultas Eloquent ao tenant atual.
 *
 * Sem tenant ativo a consulta não devolve nada (fail-closed). Comandos de
 * sistema que precisam ver todos os tenants removem o escopo explicitamente
 * com withoutGlobalScope(TenantScope::class).
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = app(CurrentTenant::class)->id();
        $column = $model->qualifyColumn('tenant_id');

        if ($tenantId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($column, $tenantId);
    }
}
