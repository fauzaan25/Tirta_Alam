<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-canvas scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Taman Wisata Tirta Alam - Sagalaherang, Subang' }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex flex-col min-h-screen bg-canvas text-primary-dark antialiased font-sans">
    <!-- Header / Navbar Publik -->
    <header x-data="{ mobileMenuOpen: false }" class="bg-primary-dark border-b border-muted/30 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                        <div class="w-10 h-10 rounded-xl bg-primary border border-muted/40 flex items-center justify-center text-white font-extrabold text-lg shadow-sm transition">
                            TA
                        </div>
                        <div>
                            <span class="block text-base sm:text-lg font-extrabold text-white leading-tight">Tirta Alam</span>
                            <span class="block text-[11px] text-canvas/80 font-medium">Sagalaherang, Subang</span>
                        </div>
                    </a>
                </div>

                <!-- Navigasi Desktop -->
                <nav class="hidden md:flex items-center space-x-1 lg:space-x-2 text-sm font-medium">
                    <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg transition {{ request()->routeIs('home') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:text-white hover:bg-primary' }}">
                        Beranda
                    </a>
                    <a href="{{ route('informasi') }}" class="px-3 py-2 rounded-lg transition {{ request()->routeIs('informasi') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:text-white hover:bg-primary' }}">
                        Profil &amp; Fasilitas
                    </a>
                    <a href="{{ route('fasilitas') }}" class="px-3 py-2 rounded-lg transition {{ request()->routeIs('fasilitas') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:text-white hover:bg-primary' }}">
                        Kolam &amp; Wahana
                    </a>
                    <a href="{{ route('tiket.info') }}" class="px-3 py-2 rounded-lg transition {{ request()->routeIs('tiket.info') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:text-white hover:bg-primary' }}">
                        Daftar Tiket
                    </a>
                    <a href="{{ route('sewa.index') }}" class="px-3 py-2 rounded-lg transition {{ request()->routeIs('sewa.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:text-white hover:bg-primary' }}">
                        Aula &amp; Penginapan
                    </a>
                </nav>

                <!-- Tombol Aksi Masuk / Register / Akun -->
                <div class="hidden md:flex items-center gap-3">
                    @if (Route::has('login'))
                        @auth
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-canvas">Halo, <strong class="text-white">{{ Auth::user()->nama }}</strong></span>
                                @if (in_array(Auth::user()->role, ['admin', 'owner', 'kasir']))
                                    <a href="{{ route('dashboard') }}" class="inline-flex items-center px-3.5 py-2 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold rounded-lg shadow-sm transition">
                                        Dashboard
                                    </a>
                                @else
                                    <a href="{{ route('pembelian-tiket.pengunjung.create') }}" class="inline-flex items-center px-3 py-1.5 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold rounded-lg shadow-sm transition">
                                        Beli Tiket
                                    </a>
                                    <a href="{{ route('pembelian-tiket.pengunjung.index') }}" class="inline-flex items-center px-3 py-1.5 bg-primary hover:bg-white hover:text-primary-dark text-white text-xs font-semibold rounded-lg border border-muted/40 transition">
                                        Tiket Saya
                                    </a>
                                    <a href="{{ route('penyewaan.pengunjung.index') }}" class="inline-flex items-center px-3 py-1.5 bg-primary hover:bg-white hover:text-primary-dark text-white text-xs font-semibold rounded-lg border border-muted/40 transition">
                                        Sewa Saya
                                    </a>
                                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center px-3 py-1.5 bg-primary hover:bg-white hover:text-primary-dark text-white text-xs font-semibold rounded-lg border border-muted/40 transition">
                                        Akun Saya
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-red-200 hover:text-white font-medium px-2 py-1 transition">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="text-sm font-medium text-canvas hover:text-white px-3 py-2 transition">
                                Masuk
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex items-center px-4 py-2 bg-white hover:bg-canvas text-primary-dark text-sm font-semibold rounded-lg shadow-sm transition">
                                    Daftar
                                </a>
                            @endif
                        @endauth
                    @endif
                </div>

                <!-- Tombol Menu Mobile Hamburger -->
                <div class="flex md:hidden">
                    <button @click="mobileMenuOpen = !mobileMenuOpen" type="button" aria-label="Buka menu navigasi" class="text-canvas hover:text-white focus:outline-none p-2 rounded-lg hover:bg-primary">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menu Mobile (Dropdown) -->
        <div x-show="mobileMenuOpen" x-cloak class="md:hidden border-t border-muted/30 bg-primary-dark px-4 pt-3 pb-4 space-y-1.5 shadow-md">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('home') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">Beranda</a>
            <a href="{{ route('informasi') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('informasi') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">Profil &amp; Fasilitas</a>
            <a href="{{ route('fasilitas') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('fasilitas') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">Kolam &amp; Wahana</a>
            <a href="{{ route('tiket.info') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('tiket.info') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">Daftar Tiket</a>
            <a href="{{ route('sewa.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('sewa.*') ? 'bg-primary text-white font-semibold' : 'text-canvas hover:bg-primary hover:text-white' }}">Aula &amp; Penginapan</a>

            <div class="pt-3 mt-2 border-t border-muted/30 space-y-2">
                @if (Route::has('login'))
                    @auth
                        <div class="px-3 py-1 text-xs text-canvas">
                            Masuk sebagai <strong class="text-white">{{ Auth::user()->nama }}</strong>
                        </div>
                        @if (in_array(Auth::user()->role, ['admin', 'owner', 'kasir']))
                            <a href="{{ route('dashboard') }}" class="block w-full text-center px-4 py-2 bg-white text-primary-dark rounded-lg font-semibold text-sm">Dashboard Operasional</a>
                        @else
                            <a href="{{ route('pembelian-tiket.pengunjung.create') }}" class="block w-full text-center px-4 py-2 bg-white text-primary-dark rounded-lg font-semibold text-sm">Beli Tiket Online</a>
                            <a href="{{ route('pembelian-tiket.pengunjung.index') }}" class="block w-full text-center px-4 py-2 bg-primary text-white border border-muted/40 rounded-lg font-semibold text-sm">Riwayat Tiket Saya</a>
                            <a href="{{ route('penyewaan.pengunjung.index') }}" class="block w-full text-center px-4 py-2 bg-primary text-white border border-muted/40 rounded-lg font-semibold text-sm">Riwayat Sewa Saya</a>
                            <a href="{{ route('profile.edit') }}" class="block w-full text-center px-4 py-2 bg-primary text-white border border-muted/40 rounded-lg font-semibold text-sm">Akun Saya</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full text-center px-4 py-2 bg-red-50 text-red-700 rounded-lg font-medium text-sm border border-red-200">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="block text-center px-4 py-2 text-white border border-muted/40 rounded-lg font-medium text-sm">Masuk</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="block text-center px-4 py-2 bg-white text-primary-dark rounded-lg font-semibold text-sm">Daftar Pengunjung</a>
                        @endif
                    @endauth
                @endif
            </div>
        </div>
    </header>

    <!-- Notifikasi Flash Message -->
    @if (session('success') || session('error'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            @if (session('success'))
                <div class="p-4 rounded-xl bg-white border border-primary text-primary-dark text-sm flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    <!-- Konten Halaman Utama -->
    <main class="flex-grow">
        @if (isset($slot) && trim($slot) !== '')
            {{ $slot }}
        @else
            @yield('content')
        @endif
    </main>

    <!-- Footer Publik -->
    <footer id="kontak" class="bg-primary-dark text-canvas mt-16 border-t border-muted/30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Info Tempat -->
                <div class="md:col-span-2">
                    <h3 class="text-white text-lg font-bold mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-primary border border-muted/40 flex items-center justify-center text-white text-xs font-extrabold">TA</span>
                        Taman Wisata Tirta Alam
                    </h3>
                    <p class="text-sm text-canvas/80 leading-relaxed max-w-md">
                        Destinasi wisata rekreasi keluarga di Sagalaherang, Subang yang memadukan kesegaran 4 kolam renang mata air pegunungan alami, aneka wahana permainan, gazebo teduh, aula pertemuan, dan penginapan nyaman.
                    </p>
                </div>

                <!-- Navigasi Cepat -->
                <div>
                    <h4 class="text-white font-semibold mb-3 text-sm uppercase tracking-wider">Tautan Wisata</h4>
                    <ul class="text-sm space-y-2 text-canvas/80">
                        <li><a href="{{ route('home') }}" class="hover:text-white transition">Beranda</a></li>
                        <li><a href="{{ route('informasi') }}" class="hover:text-white transition">Profil &amp; Fasilitas</a></li>
                        <li><a href="{{ route('fasilitas') }}" class="hover:text-white transition">Kolam &amp; Wahana</a></li>
                        <li><a href="{{ route('tiket.info') }}" class="hover:text-white transition">Daftar Harga Tiket</a></li>
                        <li><a href="{{ route('sewa.index') }}" class="hover:text-white transition">Aula &amp; Penginapan</a></li>
                    </ul>
                </div>

                <!-- Jam Operasional & Lokasi -->
                <div>
                    <h4 class="text-white font-semibold mb-3 text-sm uppercase tracking-wider">Jam Buka &amp; Lokasi</h4>
                    <ul class="text-sm space-y-2 text-canvas/80">
                        <li><strong class="text-white">Buka Setiap Hari:</strong> 08.00 - 17.00 WIB</li>
                        <li><strong class="text-white">Loket Tiket:</strong> 08.00 - 16.30 WIB</li>
                        <li><strong class="text-white">Alamat:</strong> Kec. Sagalaherang, Kab. Subang, Jawa Barat 41282</li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-muted/30 text-center text-xs text-canvas/80">
                <p>Taman Wisata Tirta Alam Sagalaherang, Subang.</p>
            </div>
        </div>
    </footer>
</body>
</html>
