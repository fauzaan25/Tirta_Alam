<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Memeriksa apakah pengguna yang login memiliki salah satu role yang diizinkan.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Periksa apakah role user cocok dengan salah satu role yang diperbolehkan
        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        // Tampilkan respons 403 dengan halaman khusus jika tidak berhak
        abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman ini.');
    }
}

