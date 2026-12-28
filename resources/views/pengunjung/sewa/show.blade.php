<x-public-layout>
    <x-slot:title>
        Bukti Sewa {{ $penyewaan->kode_sewa }} - Taman Wisata Tirta Alam
    </x-slot>

    @php
        $badgeStyle = match ($penyewaan->status) {
            'menunggu' => 'bg-amber-100 text-amber-800 border-amber-300',
            'terkonfirmasi' => 'bg-canvas text-primary border-muted/40',
            'selesai' => 'bg-canvas text-primary border-muted/40',
            'dibatalkan' => 'bg-red-100 text-red-800 border-red-300',
            default => 'bg-canvas text-primary-dark border-muted/40',
        };
    @endphp

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('penyewaan.pengunjung.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Riwayat Penyewaan Saya
            </a>

            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition">
                Cetak Bukti Sewa
            </button>
        </div>

        <div class="bg-white rounded-3xl border border-muted/30 shadow-lg overflow-hidden">
            <div class="bg-primary text-white px-6 sm:px-8 py-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] uppercase tracking-widest text-canvas font-bold">Bukti Pengajuan Penyewaan</p>
                    <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">{{ $penyewaan->fasilitasSewa?->nama ?? 'Fasilitas Sewa' }}</h1>
                    <p class="text-xs text-canvas">Taman Wisata Tirta Alam &bull; Sagalaherang, Subang</p>
                </div>
                <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $badgeStyle }}">
                    {{ $penyewaan->status_label }}
                </span>
            </div>

            <div class="px-6 sm:px-8 py-5 bg-canvas border-b border-dashed border-muted/30 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-muted">Kode Penyewaan</p>
                <p class="mt-1 font-mono text-3xl font-extrabold tracking-widest text-primary-dark select-all">
                    {{ $penyewaan->kode_sewa }}
                </p>
            </div>

            <div class="px-6 sm:px-8 py-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Nama Penyewa</span>
                        <span class="block font-bold text-primary-dark mt-0.5">{{ $penyewaan->nama_penyewa }}</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Nomor Telepon</span>
                        <span class="block font-bold text-primary-dark mt-0.5">{{ $penyewaan->no_telepon }}</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Tanggal Mulai &ndash; Selesai</span>
                        <span class="block font-bold text-primary mt-0.5">
                            {{ $penyewaan->tanggal_mulai->format('d M Y') }} &ndash; {{ $penyewaan->tanggal_selesai->format('d M Y') }}
                        </span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-canvas border border-muted/20">
                        <span class="block text-[11px] text-muted">Durasi Sewa</span>
                        <span class="block font-bold text-primary-dark mt-0.5">{{ $penyewaan->jumlah_hari }} Hari</span>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-canvas border border-muted/30 flex items-center justify-between">
                    <div>
                        <span class="block text-xs font-semibold text-primary">Total Biaya Sewa</span>
                        <span class="block text-[11px] text-primary">
                            Rp{{ number_format((float) ($penyewaan->fasilitasSewa?->harga ?? 0), 0, ',', '.') }} &times; {{ $penyewaan->jumlah_hari }} hari
                        </span>
                    </div>
                    <span class="text-2xl font-extrabold text-primary">
                        Rp{{ number_format((float) $penyewaan->total_harga, 0, ',', '.') }}
                    </span>
                </div>

                @if ($penyewaan->status === 'menunggu')
                    @if (! $penyewaan->pembayaran)
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <strong>Menunggu Pembayaran:</strong> Silakan transfer atau bayar melalui QRIS lalu unggah bukti pembayaran untuk konfirmasi jadwal sewa Anda.
                            </div>
                            <a href="{{ route('pembayaran.pengunjung.create', ['jenis' => 'sewa', 'id' => $penyewaan->id]) }}" class="px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm text-center shrink-0 print:hidden">
                                Bayar Sekarang
                            </a>
                        </div>
                    @elseif ($penyewaan->pembayaran->status === 'menunggu')
                        <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-primary-dark text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <strong>Bukti Pembayaran Terunggah ({{ $penyewaan->pembayaran->metode_label }}):</strong> Sedang menunggu verifikasi dari kasir/admin.
                            </div>
                            @if ($penyewaan->pembayaran->bukti_pembayaran)
                                <a href="{{ route('pembayaran.bukti', $penyewaan->pembayaran) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-white border border-muted/30 text-primary font-semibold text-center shrink-0 print:hidden">
                                    Lihat Bukti
                                </a>
                            @endif
                        </div>
                    @elseif ($penyewaan->pembayaran->status === 'ditolak')
                        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <strong>Bukti Pembayaran Ditolak:</strong> &ldquo;{{ $penyewaan->pembayaran->catatan }}&rdquo;. Silakan unggah ulang bukti yang valid.
                            </div>
                            <a href="{{ route('pembayaran.pengunjung.create', ['jenis' => 'sewa', 'id' => $penyewaan->id]) }}" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm text-center shrink-0 print:hidden">
                                Unggah Ulang Bukti
                            </a>
                        </div>
                    @endif
                @elseif ($penyewaan->status === 'terkonfirmasi')
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-primary-dark text-xs leading-relaxed">
                        <strong>Terkonfirmasi:</strong> Penyewaan Anda telah dikonfirmasi. Tunjukkan kode <strong>{{ $penyewaan->kode_sewa }}</strong> kepada petugas saat kedatangan.
                    </div>
                @elseif ($penyewaan->status === 'dibatalkan')
                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-xs leading-relaxed">
                        <strong>Dibatalkan:</strong> Pengajuan penyewaan ini telah dibatalkan.
                    </div>
                @endif

                <div class="pt-3 border-t border-muted/20 flex items-center justify-between text-[11px] text-muted">
                    <span>Sumber: {{ strtoupper($penyewaan->sumber) }}</span>
                    <span>Diajukan: {{ $penyewaan->created_at->format('d M Y H:i') }} WIB</span>
                </div>
            </div>
        </div>
    </div>
</x-public-layout>
