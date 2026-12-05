<?php

use App\Modules\Tenancy\Http\Middleware\InitializeTenancyByUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Em produção o Caddy termina o HTTPS e repassa ao PHP-FPM pela rede
        // interna do Compose. Sem isso, o Laravel gera URLs http://.
        $middleware->trustProxies(at: '*');

        // O webhook do Telegram é autenticado pelo cabeçalho secreto, não por CSRF.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        $middleware->alias([
            'tenant' => InitializeTenancyByUser::class,
        ]);

        // O tenant precisa existir antes do route model binding, senão o escopo
        // fail-closed esconde o registro e toda rota com {model} vira 404.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: InitializeTenancyByUser::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
