<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard Operasional' }} - Taman Wisata Tirta Alam</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-canvas font-sans antialiased text-primary-dark" x-data="{ sidebarOpen: false }">
    <div class="min-h-full flex">
        <!-- Overlay Sidebar Mobile -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-primary-dark/60 lg:hidden transition-opacity"></div>

        <!-- Sidebar Utama -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-64 bg-primary-dark text-white transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col shrink-0 shadow-lg">
            <!-- Sidebar Header / Brand -->
            <div class="h-16 flex items-center justify-between px-5 bg-primary-dark border-b border-muted/30">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-md bg-primary border border-muted/40 flex items-center justify-center font-bold text-white text-base">
                        TA
                    </div>
                    <div>
                        <span class="font-bold text-white tracking-wide text-sm block">Tirta Alam</span>
                        <span class="text-[10px] text-canvas/80 font-semibold uppercase tracking-wider block">Panel Operasional</span>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="text-canvas/80 hover:text-white lg:hidden">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Identitas User & Role Badge -->
            <div class="px-5 py-4 border-b border-muted/30 bg-primary/40">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-primary border border-muted/40 flex items-center justify-center text-white font-bold text-sm uppercase">
                        {{ substr(Auth::user()->nama ?? 'Pengguna', 0, 2) }}
                    </div>
                    <div class="truncate">
                        <p class="text-sm font-semibold text-white truncate">{{ Auth::user()->nama ?? 'Tamu Operasional' }}</p>
                        <div class="flex items-center gap-1 mt-0.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-primary text-canvas border border-muted/40 uppercase">
                                {{ Auth::user()->role ?? 'Admin' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigasi Menu Sidebar -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
                <!-- Group: Utama -->
                <div class="px-3 pb-1 text-[11px] font-bold text-canvas/70 uppercase tracking-wider">
                    Menu Utama
                </div>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition font-medium {{ request()->routeIs('dashboard') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Dashboard
                </a>

                <!-- Group: Operasional Loket & Transaksi -->
                <div class="pt-4 px-3 pb-1 text-[11px] font-bold text-canvas/70 uppercase tracking-wider">
                    Operasional
                </div>
                <a href="{{ route('pembelian-tiket.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('pembelian-tiket.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                    </svg>
                    Transaksi Tiket
                </a>
                <a href="{{ route('penyewaan.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('penyewaan.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    Sewa Aula &amp; Penginapan
                </a>
                <a href="{{ route('pembayaran.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('pembayaran.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Verifikasi Pembayaran
                </a>

                <!-- Group: Laporan -->
                <div class="pt-4 px-3 pb-1 text-[11px] font-bold text-canvas/70 uppercase tracking-wider">
                    Laporan &amp; Rekap
                </div>
                <a href="{{ route('laporan.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('laporan.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Laporan Transaksi
                </a>

                <!-- Group: Master Data & Manajemen Sistem -->
                <div class="pt-4 px-3 pb-1 text-[11px] font-bold text-canvas/70 uppercase tracking-wider">
                    Master Data &amp; Sistem
                </div>

                @if (Auth::user()->isAdmin() || Auth::user()->isOwner())
                    <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('users.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        Data Pengguna
                    </a>
                @endif

                <a href="{{ route('profil-wisata.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('profil-wisata.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Profil Wisata
                </a>

                <a href="{{ route('tikets.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('tikets.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                    </svg>
                    Master Tiket
                </a>

                <a href="{{ route('fasilitas-sewa.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('fasilitas-sewa.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path>
                    </svg>
                    Aula &amp; Penginapan
                </a>
            </nav>

            <!-- Sidebar Footer (Kembali ke Halaman Publik) -->
            <div class="p-3 border-t border-muted/30 text-xs">
                <a href="{{ route('home') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg text-canvas/80 hover:bg-primary hover:text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    Lihat Website Publik
                </a>
            </div>
        </aside>

        <!-- Area Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Topbar Header -->
            <header class="h-16 bg-white border-b border-muted/30 flex items-center justify-between px-4 sm:px-6 lg:px-8 sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true" class="text-primary hover:text-primary-dark focus:outline-none lg:hidden p-1 rounded-md">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <h1 class="text-lg font-bold text-primary-dark">
                        {{ $header ?? 'Panel Operasional' }}
                    </h1>
                </div>

                <!-- User Dropdown & Logout -->
                <div class="flex items-center">
                    <div x-data="{ userMenuOpen: false }" class="relative">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 text-sm text-primary-dark hover:text-primary focus:outline-none py-1 px-2 rounded-lg hover:bg-canvas transition">
                            <div class="w-8 h-8 rounded-full bg-primary text-white font-bold flex items-center justify-center text-xs uppercase">
                                {{ substr(Auth::user()->nama ?? 'U', 0, 1) }}
                            </div>
                            <span class="font-medium hidden md:inline-block">{{ Auth::user()->nama ?? 'User' }}</span>
                            <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <div x-show="userMenuOpen" x-cloak @click.away="userMenuOpen = false" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-1 border border-muted/30 z-50 text-sm">
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-primary-dark hover:bg-canvas">
                                Profil Akun
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-red-600 hover:bg-red-50 font-medium">
                                    Keluar (Logout)
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <!-- Flash Notification Success/Error -->
                @if (session('success'))
                    <div class="mb-6 p-4 rounded-lg bg-white border border-primary text-primary-dark text-sm flex items-center gap-3">
                        <svg class="w-5 h-5 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm flex items-center gap-3">
                        <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if (isset($slot) && trim($slot) !== '')
                    {{ $slot }}
                @else
                    @yield('content')
                @endif
            </main>
        </div>
    </div>
</body>
</html>
