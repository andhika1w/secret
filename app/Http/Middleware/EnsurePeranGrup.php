<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute hanya untuk kelompok peran tertentu, misalnya `grup:superadmin,bhp`.
 */
class EnsurePeranGrup
{
    public function handle(Request $request, Closure $next, string ...$grup): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->peran->grup(), $grup, true)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
