<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define o tenant da requisição a partir do usuário autenticado.
 * Deve rodar depois do middleware auth.
 */
class InitializeTenancyByUser
{
    public function __construct(private CurrentTenant $currentTenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->user()?->tenant;

        abort_if($tenant === null, 403, 'Usuário sem organização vinculada.');
        abort_unless($tenant->isActive(), 403, 'Organização suspensa.');

        $this->currentTenant->set($tenant);

        try {
            return $next($request);
        } finally {
            $this->currentTenant->forget();
        }
    }
}
