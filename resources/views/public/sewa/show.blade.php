<x-public-layout>
    <x-slot:title>
        {{ $fasilitasSewa->nama }} - Aula &amp; Penginapan Tirta Alam
    </x-slot>

    <!-- Header Halaman -->
    <section class="bg-primary text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('sewa.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-canvas hover:text-white mb-4 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Aula &amp; Penginapan
            </a>

            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-white/15 text-canvas border border-white/25">
                    {{ $fasilitasSewa->jenis === 'aula' ? 'Aula Pertemuan' : 'Penginapan' }}
                </span>

                @if ($fasilitasSewa->status_ketersediaan === 'tersedia')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-primary text-canvas border border-canvas/30">
                        <span class="w-2 h-2 rounded-full bg-canvas"></span>
                        Tersedia
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-500/30 text-red-100 border border-red-300/40">
                        <span class="w-2 h-2 rounded-full bg-red-300"></span>
                        Tidak Tersedia
                    </span>
                @endif
            </div>

            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $fasilitasSewa->nama }}</h1>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Kolom Kiri: Detail Fasilitas & Kalender Ketersediaan -->
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-6 sm:p-8">
                    <h2 class="text-lg font-extrabold text-primary-dark mb-3">Deskripsi &amp; Kelengkapan Fasilitas</h2>
                    <p class="text-sm text-muted leading-relaxed whitespace-pre-line">
                        {{ $fasilitasSewa->fasilitas }}
                    </p>

                    @php
                        $daftarPoin = collect(explode(',', $fasilitasSewa->fasilitas))
                            ->map(fn ($p) => trim($p, " .\n\r\t"))
                            ->filter();
                    @endphp

                    @if ($daftarPoin->count() > 1)
                        <div class="mt-6 pt-6 border-t border-muted/20">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-primary mb-3">Ringkasan Fasilitas Tersedia</h3>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-sm text-primary-dark">
                                @foreach ($daftarPoin as $poin)
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        <span>{{ ucfirst($poin) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <!-- Kalender & Daftar Tanggal Terisi -->
                <x-kalender-ketersediaan :tanggal-terisi="$tanggalTerisi" :jadwal-list="$jadwalTerisi" />

                <!-- Informasi Ketentuan Sewa -->
                <div class="bg-canvas rounded-2xl border border-muted/30 p-6">
                    <h3 class="text-base font-extrabold text-primary-dark mb-3">Informasi Penyewaan</h3>
                    <ul class="space-y-2 text-xs sm:text-sm text-primary-dark">
                        <li class="flex items-start gap-2">
                            <span class="text-primary font-bold">&bull;</span>
                            <span>Tarif dihitung per hari sesuai tanggal mulai dan tanggal selesai penyewaan.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-primary font-bold">&bull;</span>
                            <span>Ketersediaan jadwal akan diperiksa berdasarkan tanggal agar tidak bentrok dengan penyewaan aktif lainnya.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-primary font-bold">&bull;</span>
                            <span>Kawasan wisata buka setiap hari pukul 08.00 - 17.00 WIB di Sagalaherang, Subang.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Kolom Kanan: Kartu Tarif & Tombol Sewa -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-2xl border border-muted/30 shadow-md p-6 sticky top-24 space-y-5">
                    <div>
                        <span class="text-xs font-semibold text-muted uppercase tracking-wider">Tarif Sewa</span>
                        <p class="text-3xl font-extrabold text-primary mt-1">
                            Rp{{ number_format((float) $fasilitasSewa->harga, 0, ',', '.') }}
                            <span class="text-xs font-normal text-muted">/ hari</span>
                        </p>
                    </div>

                    <div class="space-y-2.5 py-4 border-y border-muted/20 text-xs">
                        <div class="flex justify-between">
                            <span class="text-muted">Kategori</span>
                            <span class="font-bold text-primary-dark capitalize">{{ $fasilitasSewa->jenis }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Status Unit</span>
                            <span class="font-bold {{ $fasilitasSewa->status_ketersediaan === 'tersedia' ? 'text-primary' : 'text-red-600' }}">
                                {{ $fasilitasSewa->status_ketersediaan === 'tersedia' ? 'Tersedia' : 'Tidak Tersedia' }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Lokasi</span>
                            <span class="font-semibold text-primary-dark">Sagalaherang, Subang</span>
                        </div>
                    </div>

                    <!-- Tombol Sewa -->
                    @if ($fasilitasSewa->status_ketersediaan === 'tersedia')
                        @if (Auth::check() && (Auth::user()->isAdmin() || Auth::user()->isKasir()))
                            <a href="{{ route('penyewaan.loket.create', ['fasilitas_sewa_id' => $fasilitasSewa->id]) }}" class="block text-center w-full py-3 px-4 rounded-xl bg-primary hover:bg-primary-dark text-white font-bold text-sm shadow-sm transition">
                                Input Sewa Loket
                            </a>
                        @elseif (! Auth::check() || Auth::user()->isPengunjung())
                            <a href="{{ route('penyewaan.pengunjung.create', $fasilitasSewa) }}" class="block text-center w-full py-3 px-4 rounded-xl bg-primary hover:bg-primary-dark text-white font-bold text-sm shadow-sm transition">
                                Sewa Sekarang
                            </a>
                        @endif
                    @else
                        <button type="button" disabled class="w-full py-3 px-4 rounded-xl bg-canvas text-muted font-semibold text-sm cursor-not-allowed">
                            Sedang Tidak Tersedia
                        </button>
                    @endif

                    <a href="{{ route('tiket.info') }}" class="block text-center text-xs font-semibold text-primary hover:text-primary-dark hover:underline pt-1">
                        Lihat Daftar Tiket Masuk &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Pilihan Aula & Penginapan Lainnya -->
        @if ($lainnya->isNotEmpty())
            <section class="mt-14 pt-10 border-t border-muted/30">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-extrabold text-primary-dark">Pilihan Aula &amp; Penginapan Lainnya</h2>
                    <a href="{{ route('sewa.index') }}" class="text-xs font-semibold text-primary hover:underline">Lihat semua &rarr;</a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ($lainnya as $item)
                        <a href="{{ route('sewa.show', $item) }}" class="bg-white rounded-2xl border border-muted/30 hover:border-primary shadow-sm hover:shadow-md p-5 transition flex flex-col justify-between">
                            <div>
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $item->jenis === 'aula' ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                    {{ $item->jenis }}
                                </span>
                                <h3 class="font-bold text-primary-dark mt-2">{{ $item->nama }}</h3>
                                <p class="text-xs text-muted mt-1 line-clamp-2">{{ \Illuminate\Support\Str::limit($item->fasilitas, 95) }}</p>
                            </div>
                            <p class="mt-4 pt-3 border-t border-muted/20 text-base font-extrabold text-primary">
                                Rp{{ number_format((float) $item->harga, 0, ',', '.') }}
                                <span class="text-xs font-normal text-muted">/ hari</span>
                            </p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-public-layout>