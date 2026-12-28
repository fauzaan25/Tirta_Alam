<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Akses Ditolak | Taman Wisata Tirta Alam</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Vite Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex items-center justify-center p-6 text-primary-dark font-sans">
    <div class="max-w-md w-full text-center bg-white rounded-2xl shadow-lg border border-muted/20 p-8 sm:p-10">
        <!-- Icon 403 -->
        <div class="w-16 h-16 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-5">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </div>

        <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200 mb-3">
            Error 403: Akses Terlarang
        </span>

        <h1 class="text-2xl font-bold text-primary-dark mb-2">
            Akses Ditolak
        </h1>

        <p class="text-sm text-muted mb-6 leading-relaxed">
            {{ $exception->getMessage() ?: 'Maaf, akun Anda tidak memiliki hak akses yang diizinkan untuk membuka halaman ini.' }}
        </p>

        @auth
            <div class="bg-canvas rounded-lg p-3 text-xs text-muted mb-6 border border-muted/20">
                <span>Login sebagai: <strong>{{ Auth::user()->nama }}</strong></span>
                <span class="mx-1">&bull;</span>
                <span class="uppercase font-semibold text-primary">Role: {{ Auth::user()->role }}</span>
            </div>
        @endauth

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
            @auth
                @if (in_array(Auth::user()->role, ['admin', 'owner', 'kasir']))
                    <a href="{{ url('/dashboard') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-white text-sm font-medium transition shadow-sm">
                        Ke Dashboard Operasional
                    </a>
                @else
                    <a href="{{ url('/') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-white text-sm font-medium transition shadow-sm">
                        Kembali ke Beranda
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-white text-sm font-medium transition shadow-sm">
                    Masuk ke Akun
                </a>
            @endauth

            <a href="javascript:history.back()" class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-canvas hover:bg-canvas text-primary-dark text-sm font-medium transition">
                Halaman Sebelumnya
            </a>
        </div>
    </div>
</body>
</html>
