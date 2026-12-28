<x-public-layout>
    <x-slot:title>
        Taman Wisata Tirta Alam - Wisata Air Alami Sagalaherang, Subang
    </x-slot>

    <!-- ============================================================ -->
    <!-- 1. HERO SECTION (Tema Hijau-Biru Wisata Air & Alam)          -->
    <!-- ============================================================ -->
    <section class="relative bg-primary-dark text-white overflow-hidden">
        <!-- Dekorasi Cahaya Air & Alam -->
        <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-primary/40 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-primary/40 blur-3xl"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 lg:py-28">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/10 text-canvas border border-canvas/30 backdrop-blur-sm mb-5">
                        <span class="w-2 h-2 rounded-full bg-canvas"></span>
                        Sagalaherang, Subang &bull; Mata Air Pegunungan Alami
                    </span>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight text-white mb-5">
                        Kesegaran Wisata Air Keluarga di <span class="text-canvas">Taman Wisata Tirta Alam</span>
                    </h1>

                    <p class="text-base sm:text-lg text-canvas leading-relaxed mb-8 max-w-2xl">
                        Rasakan kejernihan 4 kolam renang dari mata air alami tanpa kaporit, serunya aneka wahana rekreasi keluarga, gazebo teduh, serta aula dan penginapan bernuansa sejuk pegunungan.
                    </p>

                    <div class="flex flex-wrap items-center gap-3.5">
                        <a href="{{ route('tiket.info') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-canvas text-primary-dark font-bold text-sm shadow-lg shadow-primary-dark/30 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                            </svg>
                            Lihat Daftar Tiket
                        </a>
                        <a href="{{ route('informasi') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-sm border border-white/25 backdrop-blur-sm transition">
                            Profil &amp; Fasilitas Lengkap
                        </a>
                    </div>
                </div>

                <!-- Panel Ringkasan Cepat di Hero (Desktop) -->
                <div class="lg:col-span-5">
                    <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 shadow-2xl space-y-4">
                        <div class="flex items-center justify-between border-b border-white/15 pb-4">
                            <div>
                                <p class="text-xs uppercase tracking-wider text-canvas font-semibold">Jam Buka Wisata</p>
                                <p class="text-2xl font-extrabold text-white mt-0.5">08.00 - 17.00 WIB</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-primary text-canvas border border-canvas/30">
                                Buka Setiap Hari
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-center">
                            <div class="bg-white/10 rounded-xl p-3.5">
                                <p class="text-2xl font-extrabold text-canvas">4</p>
                                <p class="text-xs text-canvas mt-0.5">Kolam Renang Alami</p>
                            </div>
                            <div class="bg-white/10 rounded-xl p-3.5">
                                <p class="text-2xl font-extrabold text-canvas">8+</p>
                                <p class="text-xs text-canvas mt-0.5">Wahana Keluarga</p>
                            </div>
                            <div class="bg-white/10 rounded-xl p-3.5">
                                <p class="text-2xl font-extrabold text-canvas">
                                    Rp{{ number_format((float) ($tiketUtama?->harga ?? 20000), 0, ',', '.') }}
                                </p>
                                <p class="text-xs text-canvas mt-0.5">Tiket Masuk / Orang</p>
                            </div>
                            <div class="bg-white/10 rounded-xl p-3.5">
                                <p class="text-2xl font-extrabold text-canvas">Gratis</p>
                                <p class="text-xs text-canvas mt-0.5">Anak Usia &lt; 3 Tahun</p>
                            </div>
                        </div>

                        <p class="text-xs text-canvas flex items-center gap-2 pt-1">
                            <svg class="w-4 h-4 text-canvas shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                            Tiket masuk sudah termasuk premi asuransi perlindungan pengunjung.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================ -->
    <!-- 2. KARTU RINGKASAN INFO UTAMA                                -->
    <!-- ============================================================ -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Kartu 1: Harga Tiket -->
            <div class="bg-white rounded-2xl shadow-md p-6 border border-muted/30 flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-canvas text-primary flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-primary-dark uppercase tracking-wide">Tiket Masuk</h2>
                    <p class="text-2xl font-extrabold text-primary mt-1">
                        Rp{{ number_format((float) ($tiketUtama?->harga ?? 20000), 0, ',', '.') }}
                        <span class="text-xs text-muted font-normal">/ orang</span>
                    </p>
                    <p class="text-xs text-muted mt-1">Usia di bawah 3 tahun gratis, sudah termasuk asuransi pengunjung.</p>
                </div>
            </div>

            <!-- Kartu 2: Jam Operasional -->
            <div class="bg-white rounded-2xl shadow-md p-6 border border-muted/30 flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-canvas text-primary flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-primary-dark uppercase tracking-wide">Jam Operasional</h2>
                    <p class="text-2xl font-extrabold text-primary mt-1">
                        08.00 - 17.00 <span class="text-xs text-muted font-normal">WIB</span>
                    </p>
                    <p class="text-xs text-muted mt-1">Buka setiap hari (Senin - Minggu &amp; Hari Libur Nasional).</p>
                </div>
            </div>

            <!-- Kartu 3: Lokasi -->
            <div class="bg-white rounded-2xl shadow-md p-6 border border-muted/30 flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-canvas text-primary flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-primary-dark uppercase tracking-wide">Lokasi Wisata</h2>
                    <p class="text-lg font-extrabold text-primary mt-1">Sagalaherang, Subang</p>
                    <p class="text-xs text-muted mt-1">Suasana sejuk pegunungan dengan area parkir luas untuk rombongan.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================ -->
    <!-- 3. RINGKASAN PROFIL WISATA (Data Dinamis dari DB)            -->
    <!-- ============================================================ -->
    @php
        $daftarProfil = $profils->get('profil', collect());
        $profilUtama = $daftarProfil->first();
    @endphp
    @if ($profilUtama)
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-8">
            <div class="bg-white rounded-3xl border border-muted/30 shadow-sm overflow-hidden">
                <div class="grid grid-cols-1 lg:grid-cols-12">
                    <div class="lg:col-span-5 bg-primary relative min-h-[240px] flex items-center justify-center p-8 text-white">
                        @if ($profilUtama->gambar)
                            <img src="{{ asset('storage/' . $profilUtama->gambar) }}" alt="{{ $profilUtama->judul }}" class="absolute inset-0 w-full h-full object-cover">
                        @else
                            <div class="text-center space-y-3">
                                <div class="w-16 h-16 mx-auto rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center">
                                    <svg class="w-9 h-9 text-canvas" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path>
                                    </svg>
                                </div>
                                <p class="text-lg font-extrabold tracking-wide">Wisata Air Alami</p>
                                <p class="text-xs text-canvas max-w-xs mx-auto">Sumber mata air jernih langsung dari pegunungan Sagalaherang, Subang.</p>
                            </div>
                        @endif
                    </div>

                    <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
                        <span class="text-xs font-bold uppercase tracking-wider text-primary mb-2">Tentang Kami</span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-primary-dark mb-4">
                            {{ $profilUtama->judul }}
                        </h2>
                        <p class="text-sm sm:text-base text-muted leading-relaxed mb-6">
                            {{ $profilUtama->isi }}
                        </p>

                        <div class="flex flex-wrap items-center gap-4">
                            <a href="{{ route('informasi') }}" class="inline-flex items-center gap-2 text-sm font-bold text-primary hover:text-primary-dark transition">
                                Baca profil &amp; informasi selengkapnya
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- ============================================================ -->
    <!-- 4. FASILITAS & WAHANA UNGGULAN (Dinamis dari DB)             -->
    <!-- ============================================================ -->
    @php
        $sorotanFasilitas = $profils->get('fasilitas', collect())->concat($profils->get('wahana', collect()))->take(8);
    @endphp
    <section id="fasilitas" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-primary">Daya Tarik Wisata</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-primary-dark mt-1">Fasilitas &amp; Wahana Pilihan</h2>
                <p class="text-sm text-muted mt-1.5 max-w-xl">Beragam kolam renang mata air alami, wahana bermain anak hingga dewasa, serta area istirahat keluarga.</p>
            </div>
            <a href="{{ route('fasilitas') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-dark transition shrink-0">
                Lihat semua fasilitas &amp; wahana
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @forelse ($sorotanFasilitas as $item)
                <article class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:shadow-md hover:border-primary transition overflow-hidden flex flex-col">
                    @if ($item->gambar)
                        <div class="h-40 overflow-hidden bg-canvas">
                            <img src="{{ asset('storage/' . $item->gambar) }}" alt="{{ $item->judul }}" class="w-full h-full object-cover">
                        </div>
                    @else
                        <div class="h-28 {{ $item->kategori === 'fasilitas' ? 'bg-canvas' : 'bg-canvas' }} flex items-center justify-between px-5">
                            <div class="w-11 h-11 rounded-xl bg-white/90 shadow-sm flex items-center justify-center {{ $item->kategori === 'fasilitas' ? 'text-primary' : 'text-primary' }}">
                                @if ($item->kategori === 'fasilitas')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                    </svg>
                                @else
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                @endif
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $item->kategori === 'fasilitas' ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                {{ $item->kategori === 'fasilitas' ? 'Fasilitas' : 'Wahana' }}
                            </span>
                        </div>
                    @endif

                    <div class="p-5 flex-1 flex flex-col">
                        <h3 class="font-bold text-primary-dark text-base mb-1.5">{{ $item->judul }}</h3>
                        <p class="text-xs text-muted leading-relaxed flex-1">
                            {{ \Illuminate\Support\Str::limit($item->isi, 110) }}
                        </p>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-muted/30 p-8 text-center text-sm text-muted">
                    Informasi fasilitas dan wahana sedang diperbarui oleh pengelola.
                </div>
            @endforelse
        </div>
    </section>

    <!-- ============================================================ -->
    <!-- 5. DAFTAR HARGA TIKET AKTIF (Dinamis dari DB)                -->
    <!-- ============================================================ -->
    <section id="tiket" class="bg-canvas border-y border-muted/30 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-primary">Tarif Pengunjung</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-primary-dark mt-1">Daftar Tiket Masuk Tirta Alam</h2>
                <p class="text-sm text-muted mt-2">Harga transparan dan terjangkau untuk rekreasi keluarga maupun rombongan. Semua tiket sudah mencakup asuransi pengunjung.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse ($tikets as $tiket)
                    <div class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:shadow-md transition p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold {{ (float) $tiket->harga <= 0 ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                    {{ (float) $tiket->harga <= 0 ? 'Bebas Biaya' : 'Tiket Aktif' }}
                                </span>
                                <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                                </svg>
                            </div>

                            <h3 class="text-lg font-bold text-primary-dark">{{ $tiket->nama_tiket }}</h3>

                            <div class="mt-3 mb-4 pb-4 border-b border-muted/20">
                                @if ((float) $tiket->harga <= 0)
                                    <p class="text-3xl font-extrabold text-primary">Gratis</p>
                                @else
                                    <p class="text-3xl font-extrabold text-primary">
                                        Rp{{ number_format((float) $tiket->harga, 0, ',', '.') }}
                                        <span class="text-xs font-normal text-muted">/ orang</span>
                                    </p>
                                @endif
                            </div>

                            <p class="text-xs text-muted leading-relaxed">
                                {{ $tiket->keterangan ?: 'Berlaku untuk kunjungan harian pada jam operasional 08.00 - 17.00 WIB.' }}
                            </p>
                        </div>

                        <div class="mt-6 pt-4 border-t border-muted/20 flex items-center justify-between text-xs text-primary font-semibold">
                            <span>Termasuk Asuransi</span>
                            <a href="{{ route('tiket.info') }}" class="hover:underline">Detail &rarr;</a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-muted/30 p-8 text-center text-sm text-muted">
                        Daftar tiket aktif belum tersedia saat ini.
                    </div>
                @endforelse
            </div>

            <div class="mt-8 text-center">
                <a href="{{ route('tiket.info') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-primary hover:bg-primary-dark text-white text-sm font-semibold shadow-sm transition">
                    Lihat Detail &amp; Ketentuan Tiket
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- ============================================================ -->
    <!-- 6. RINGKASAN AULA & PENGINAPAN (Info Katalog)                -->
    <!-- ============================================================ -->
    @if ($fasilitasSewa->isNotEmpty())
        <section id="sewa" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-primary">Akomodasi &amp; Acara</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-primary-dark mt-1">Aula Pertemuan &amp; Penginapan</h2>
                    <p class="text-sm text-muted mt-1.5">Tersedia aula serbaguna untuk gathering rombongan serta penginapan nyaman bernuansa alam.</p>
                </div>
                <a href="{{ route('sewa.index') }}" class="text-sm font-semibold text-primary hover:text-primary-dark transition">
                    Lihat daftar aula &amp; penginapan &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($fasilitasSewa->take(3) as $fs)
                    <a href="{{ route('sewa.show', $fs) }}" class="bg-white rounded-2xl border border-muted/30 hover:border-primary hover:shadow-md p-6 shadow-sm transition flex flex-col justify-between">
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $fs->jenis === 'aula' ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }} uppercase">
                                {{ $fs->jenis }}
                            </span>
                            <h3 class="text-base font-bold text-primary-dark mt-2.5">{{ $fs->nama }}</h3>
                            <p class="text-xs text-muted mt-2 leading-relaxed">
                                {{ \Illuminate\Support\Str::limit($fs->fasilitas, 120) }}
                            </p>
                        </div>
                        <div class="mt-5 pt-4 border-t border-muted/20 flex items-baseline justify-between">
                            <span class="text-xs text-muted">Tarif sewa</span>
                            <span class="text-base font-extrabold text-primary">
                                Rp{{ number_format((float) $fs->harga, 0, ',', '.') }}
                                <span class="text-[11px] font-normal text-muted">/ hari</span>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-public-layout>