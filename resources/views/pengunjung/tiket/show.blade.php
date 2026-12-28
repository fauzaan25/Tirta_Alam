<x-public-layout>
    <x-slot:title>
        E-Tiket {{ $pembelianTiket->kode_tiket }} - Taman Wisata Tirta Alam
    </x-slot>

    @php
        $badgeStyle = match ($pembelianTiket->status) {
            'menunggu' => 'bg-amber-100 text-amber-800 border-amber-300',
            'terverifikasi' => 'bg-canvas text-primary border-muted/40',
            'selesai' => 'bg-canvas text-primary border-muted/40',
            'dibatalkan' => 'bg-red-100 text-red-800 border-red-300',
            default => 'bg-canvas text-primary-dark border-muted/40',
        };
    @endphp

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Toolbar Atas (disembunyikan saat print) -->
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('pembelian-tiket.pengunjung.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Riwayat Tiket Saya
            </a>

            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Cetak / Simpan E-Tiket
            </button>
        </div>

        <!-- Kartu E-Tiket -->
        <div class="bg-white rounded-3xl border border-muted/30 shadow-lg overflow-hidden">
            <!-- Header Kartu E-Tiket -->
            <div class="bg-primary text-white px-6 sm:px-8 py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] uppercase tracking-widest text-canvas font-bold">E-Tiket Resmi Pengunjung</p>
                        <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">Taman Wisata Tirta Alam</h1>
                        <p class="text-xs text-canvas">Sagalaherang, Subang &bull; Buka 08.00 - 17.00 WIB</p>
                    </div>
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $badgeStyle }}">
                        {{ $pembelianTiket->status_label }}
                    </span>
                </div>
            </div>

            <!-- Bagian Kode Tiket Besar -->
            <div class="px-6 sm:px-8 py-6 bg-canvas border-b border-dashed border-muted/30 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-muted">Kode E-Tiket Anda</p>
                <p class="mt-2 font-mono text-3xl sm:text-4xl font-extrabold tracking-widest text-primary-dark select-all">
                    {{ $pembelianTiket->kode_tiket }}
                </p>
                <p class="mt-2 text-xs text-muted">
                    Tunjukkan kode e-tiket ini kepada petugas loket Taman Wisata Tirta Alam saat berkunjung.
                </p>
            </div>

            <!-- Rincian Data Tiket -->
            <div class="px-6 sm:px-8 py-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Nama Pembeli</span>
                        <span class="block font-bold text-primary-dark mt-0.5">{{ $pembelianTiket->nama_pembeli }}</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Tanggal Kunjungan</span>
                        <span class="block font-bold text-primary mt-0.5">{{ $pembelianTiket->tanggal_kunjungan->format('d F Y') }}</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Jenis Tiket</span>
                        <span class="block font-bold text-primary-dark mt-0.5">{{ $pembelianTiket->tiket?->nama_tiket ?? '-' }}</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Jumlah Pengunjung</span>
                        <span class="block font-bold text-primary-dark mt-0.5">{{ $pembelianTiket->jumlah }} Orang</span>
                    </div>
                </div>

                <!-- Total Harga -->
                <div class="p-4 rounded-2xl bg-canvas border border-muted/30 flex items-center justify-between">
                    <div>
                        <span class="block text-xs font-semibold text-primary">Total Pembayaran</span>
                        <span class="block text-[11px] text-primary">Sudah termasuk asuransi perlindungan pengunjung</span>
                    </div>
                    <span class="text-2xl font-extrabold text-primary">
                        Rp{{ number_format((float) $pembelianTiket->total_harga, 0, ',', '.') }}
                    </span>
                </div>

                <!-- Panduan Status & Tombol Pembayaran -->
                @if ($pembelianTiket->status === 'menunggu')
                    @if (! $pembelianTiket->pembayaran)
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <strong>Menunggu Pembayaran:</strong> Silakan lakukan transfer bank atau QRIS lalu unggah bukti pembayaran agar tiket diverifikasi kasir.
                            </div>
                            <a href="{{ route('pembayaran.pengunjung.create', ['jenis' => 'tiket', 'id' => $pembelianTiket->id]) }}" class="px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm text-center shrink-0 print:hidden">
                                Bayar Sekarang
                            </a>
                        </div>
                    @elseif ($pembelianTiket->pembayaran->status === 'menunggu')
                        <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-primary-dark text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <strong>Bukti Pembayaran Terunggah ({{ $pembelianTiket->pembayaran->metode_label }}):</strong> Sedang menunggu verifikasi dari kasir/admin.
                            </div>
                            @if ($pembelianTiket->pembayaran->bukti_pembayaran)
                                <a href="{{ route('pembayaran.bukti', $pembelianTiket->pembayaran) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-white border border-muted/30 text-primary font-semibold text-center shrink-0 print:hidden">
                                    Lihat Bukti
                                </a>
                            @endif
                        </div>
                    @elseif ($pembelianTiket->pembayaran->status === 'ditolak')
                        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <strong>Bukti Pembayaran Ditolak:</strong> &ldquo;{{ $pembelianTiket->pembayaran->catatan }}&rdquo;. Silakan unggah ulang bukti yang valid.
                            </div>
                            <a href="{{ route('pembayaran.pengunjung.create', ['jenis' => 'tiket', 'id' => $pembelianTiket->id]) }}" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm text-center shrink-0 print:hidden">
                                Unggah Ulang Bukti
                            </a>
                        </div>
                    @endif
                @elseif ($pembelianTiket->status === 'terverifikasi')
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-primary-dark text-xs leading-relaxed">
                        <strong>Tiket Terverifikasi:</strong> Tiket Anda sudah lunas dan siap digunakan pada tanggal kunjungan. Tunjukkan kode <strong>{{ $pembelianTiket->kode_tiket }}</strong> di loket masuk.
                    </div>
                @elseif ($pembelianTiket->status === 'selesai')
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-primary-dark text-xs leading-relaxed">
                        <strong>Tiket Terpakai:</strong> Terima kasih telah berkunjung ke Taman Wisata Tirta Alam!
                    </div>
                @elseif ($pembelianTiket->status === 'dibatalkan')
                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-xs leading-relaxed">
                        <strong>Tiket Dibatalkan:</strong> Pemesanan tiket ini telah dibatalkan dan tidak dapat digunakan.
                    </div>
                @endif

                <div class="pt-3 border-t border-muted/20 flex items-center justify-between text-[11px] text-muted">
                    <span>Sumber: {{ strtoupper($pembelianTiket->sumber) }}</span>
                    <span>Waktu Pemesanan: {{ $pembelianTiket->created_at->format('d M Y H:i') }} WIB</span>
                </div>
            </div>
        </div>
    </div>
</x-public-layout>
