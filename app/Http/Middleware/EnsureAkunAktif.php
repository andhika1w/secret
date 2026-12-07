<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memutus sesi pengguna yang akunnya dinonaktifkan setelah login,
 * sehingga penonaktifan berlaku seketika di seluruh aplikasi.
 */
class EnsureAkunAktif
{
    public const PESAN_NONAKTIF = 'Akun Anda sedang dinonaktifkan. Hubungi Sekretaris atau Ketua.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->aktif) {
            return $next($request);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            abort(Response::HTTP_FORBIDDEN, self::PESAN_NONAKTIF);
        }

        return redirect()
            ->route('login')
            ->withErrors(['identitas' => self::PESAN_NONAKTIF]);
    }
}
