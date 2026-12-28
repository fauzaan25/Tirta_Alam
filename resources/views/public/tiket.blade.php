<x-public-layout>
    <x-slot:title>
        Daftar Harga Tiket Masuk - Taman Wisata Tirta Alam
    </x-slot>

    <!-- Header Halaman -->
    <section class="bg-primary text-white py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-canvas border border-white/20 mb-3">
                Tarif Resmi Pengunjung
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Daftar Tiket Masuk</h1>
            <p class="text-sm sm:text-base text-canvas mt-2 max-w-2xl">
                Informasi lengkap jenis tiket masuk Taman Wisata Tirta Alam yang aktif saat ini. Buka setiap hari pukul 08.00 - 17.00 WIB (loket buka sampai 16.30 WIB).
            </p>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">
        <!-- Kartu Daftar Tiket Aktif -->
        <section>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($tikets as $tiket)
                    <div class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:shadow-lg hover:border-primary transition overflow-hidden flex flex-col justify-between h-full">
                        <div class="flex-1 flex flex-col">
                            <div class="h-2 {{ (float) $tiket->harga <= 0 ? 'bg-primary' : 'bg-primary' }}"></div>
                            <div class="p-6 flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold {{ (float) $tiket->harga <= 0 ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ (float) $tiket->harga <= 0 ? 'bg-primary' : 'bg-primary' }}"></span>
                                        {{ (float) $tiket->harga <= 0 ? 'Tiket Gratis' : 'Tersedia' }}
                                    </span>
                                    <span class="text-xs text-muted font-medium">Per Orang</span>
                                </div>

                                <h2 class="text-xl font-extrabold text-primary-dark leading-snug">{{ $tiket->nama_tiket }}</h2>

                                <div class="my-5 pb-5 border-b border-muted/20">
                                    @if ((float) $tiket->harga <= 0)
                                        <p class="text-4xl font-extrabold text-primary">Gratis</p>
                                        <p class="text-xs text-muted mt-1">Rp0 / orang</p>
                                    @else
                                        <p class="text-4xl font-extrabold text-primary">
                                            Rp{{ number_format((float) $tiket->harga, 0, ',', '.') }}
                                        </p>
                                        <p class="text-xs text-muted mt-1">per orang / sekali masuk</p>
                                    @endif
                                </div>

                                <p class="text-sm text-muted leading-relaxed whitespace-pre-line break-words">
                                    {{ $tiket->keterangan ?: 'Tiket masuk harian untuk menikmati area Taman Wisata Tirta Alam.' }}
                                </p>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-canvas border-t border-muted/20 space-y-3 text-xs text-muted">
                            <div class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Sudah termasuk asuransi perlindungan pengunjung</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Akses 4 kolam renang mata air alami</span>
                                </div>
                            </div>

                            @guest
                                <a href="{{ route('pembelian-tiket.pengunjung.create', ['tiket_id' => $tiket->id]) }}" class="block w-full text-center py-2.5 px-4 rounded-xl bg-primary hover:bg-primary-dark text-white font-bold text-xs shadow-sm transition">
                                    Beli Tiket Ini
                                </a>
                            @else
                                @if (Auth::user()->isPengunjung())
                                    <a href="{{ route('pembelian-tiket.pengunjung.create', ['tiket_id' => $tiket->id]) }}" class="block w-full text-center py-2.5 px-4 rounded-xl bg-primary hover:bg-primary-dark text-white font-bold text-xs shadow-sm transition">
                                        Beli Tiket Ini
                                    </a>
                                @endif
                            @endguest
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-muted/30 p-12 text-center">
                        <p class="text-base font-semibold text-primary-dark">Belum ada jenis tiket aktif saat ini.</p>
                        <p class="text-sm text-muted mt-1">Silakan hubungi pengelola atau cek kembali secara berkala.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Informasi Jam Operasional & Ketentuan -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 bg-canvas rounded-2xl border border-muted/30 p-6">
                <h3 class="text-lg font-extrabold text-primary-dark mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Jadwal Operasional &amp; Loket
                </h3>
                <ul class="space-y-3 text-sm text-primary-dark">
                    <li class="flex justify-between gap-2 pb-2 border-b border-muted/30">
                        <span class="text-muted">Hari Buka</span>
                        <span class="font-bold text-primary-dark">Senin - Minggu &amp; Libur</span>
                    </li>
                    <li class="flex justify-between gap-2 pb-2 border-b border-muted/30">
                        <span class="text-muted">Jam Operasional</span>
                        <span class="font-bold text-primary">08.00 - 17.00 WIB</span>
                    </li>
                    <li class="flex justify-between gap-2 pb-2 border-b border-muted/30">
                        <span class="text-muted">Layanan Loket Fisik</span>
                        <span class="font-bold text-primary-dark">08.00 - 16.30 WIB</span>
                    </li>
                    <li class="flex justify-between gap-2">
                        <span class="text-muted">Balita &lt; 3 Tahun</span>
                        <span class="font-bold text-primary">Gratis + Asuransi</span>
                    </li>
                </ul>
            </div>

            <div class="lg:col-span-7 bg-white rounded-2xl border border-muted/30 p-6 shadow-sm">
                <h3 class="text-lg font-extrabold text-primary-dark mb-4">Ketentuan &amp; Informasi Penting</h3>
                @if ($ketentuanTiket->isNotEmpty())
                    <div class="space-y-4">
                        @foreach ($ketentuanTiket as $info)
                            <div class="p-4 rounded-xl bg-canvas border border-muted/20">
                                <h4 class="text-sm font-bold text-primary-dark">{{ $info->judul }}</h4>
                                <p class="text-xs text-muted mt-1 leading-relaxed">{{ $info->isi }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-muted leading-relaxed">
                        Tiket berlaku untuk satu kali kunjungan di hari yang sama. Anak usia di bawah 3 tahun tidak dikenakan biaya tiket masuk dan tetap dilindungi asuransi pengunjung.
                    </p>
                @endif
            </div>
        </section>
    </div>
</x-public-layout>