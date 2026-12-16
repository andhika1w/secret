<?php

use App\Http\Middleware\EnsureAkunAktif;
use App\Http\Middleware\EnsurePeranGrup;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Daftar IP proxy dibaca dinamis dari `config('trustedproxy.proxies')` (aman untuk config:cache).
        // `HEADER_X_FORWARDED_HOST` sengaja tidak dipercaya guna mencegah Host Header Poisoning.
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_PROTO |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PREFIX,
        );

        // Pasang HTTP Security Headers pada seluruh respons (publik, internal, unduhan, maupun error).
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'grup' => EnsurePeranGrup::class,
        ]);

        // Penonaktifan akun berlaku seketika: sesi yang masih hidup langsung diputus.
        $middleware->web(append: [
            EnsureAkunAktif::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
