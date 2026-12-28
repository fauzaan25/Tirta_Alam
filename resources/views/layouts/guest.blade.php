<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-canvas">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Taman Wisata Tirta Alam') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full font-sans text-primary-dark antialiased bg-canvas relative overflow-x-hidden">
        <div class="relative min-h-screen flex flex-col justify-center items-center px-4 py-10 sm:px-6">
            <!-- Brand Header -->
            <div class="mb-6 text-center">
                <a href="{{ route('home') }}" class="inline-flex flex-col items-center group">
                    <div class="w-14 h-14 rounded-2xl bg-primary flex items-center justify-center text-white font-extrabold text-xl shadow-md transition duration-200">
                        TA
                    </div>
                    <span class="mt-3 text-lg font-extrabold tracking-tight text-primary-dark">Taman Wisata Tirta Alam</span>
                    <span class="text-xs font-medium text-muted">Sagalaherang, Subang &bull; Wisata Mata Air Alami</span>
                </a>
            </div>

            <!-- Kartu Autentikasi -->
            <div class="w-full sm:max-w-lg bg-white rounded-2xl shadow-md border border-muted/30 overflow-hidden">
                <div class="h-1.5 bg-primary"></div>
                <div class="px-6 py-7 sm:px-8 sm:py-8">
                    {{ $slot }}
                </div>
            </div>

            <!-- Tautan Kembali ke Beranda -->
            <div class="mt-6 text-center">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Kembali ke Website Publik
                </a>
            </div>
        </div>
    </body>
</html>
