<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOfficerRole
{
    /**
     * Pastikan hanya petugas / admin wilayah / super admin yang dapat mengakses portal petugas.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isPetugas()) {
            if ($request->expectsJson()) {
                abort(403, 'Akses khusus petugas atau admin.');
            }

            return redirect()->route('home')
                ->with('error', 'Akses portal petugas hanya tersedia untuk akun petugas atau admin.');
        }

        return $next($request);
    }
}
