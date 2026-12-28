<x-public-layout>
    <x-slot:title>
        Riwayat Penyewaan Saya - Taman Wisata Tirta Alam
    </x-slot>

    <!-- Header -->
    <section class="bg-primary text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-canvas border border-white/20 mb-2">
                    Akun Pengunjung
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Riwayat Penyewaan Aula &amp; Penginapan</h1>
                <p class="text-sm text-canvas mt-1">Pantau status pengajuan sewa aula maupun penginapan Anda di Taman Wisata Tirta Alam.</p>
            </div>

            <a href="{{ route('sewa.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-primary hover:bg-primary-dark text-white font-bold text-xs shadow-md transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Sewa Aula / Penginapan
            </a>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Filter Status -->
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('penyewaan.pengunjung.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ !request('status') ? 'bg-primary text-white border-primary' : 'bg-white text-muted border-muted/30 hover:border-primary' }}">
                Semua Status
            </a>
            @foreach ($statusList as $key => $label)
                <a href="{{ route('penyewaan.pengunjung.index', ['status' => $key]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ request('status') === $key ? 'bg-primary text-white border-primary' : 'bg-white text-muted border-muted/30 hover:border-primary' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Daftar Riwayat Sewa -->
        <div class="space-y-4">
            @forelse ($penyewaans as $item)
                @php
                    $badgeStyle = match ($item->status) {
                        'menunggu' => 'bg-amber-100 text-amber-800 border-amber-200',
                        'terkonfirmasi' => 'bg-canvas text-primary border-muted/30',
                        'selesai' => 'bg-canvas text-primary border-muted/30',
                        'dibatalkan' => 'bg-red-100 text-red-800 border-red-200',
                        default => 'bg-canvas text-primary-dark border-muted/30',
                    };
                @endphp
                <div class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:border-primary transition p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-extrabold text-primary bg-canvas px-2.5 py-0.5 rounded-lg border border-muted/30">
                                {{ $item->kode_sewa }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeStyle }}">
                                {{ $item->status_label }}
                            </span>
                            @if ($item->fasilitasSewa)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $item->fasilitasSewa->jenis === 'aula' ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                    {{ $item->fasilitasSewa->jenis }}
                                </span>
                            @endif
                        </div>

                        <h2 class="text-base font-bold text-primary-dark">
                            {{ $item->fasilitasSewa?->nama ?? 'Fasilitas Sewa' }}
                        </h2>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                            <span>Jadwal: <strong class="text-primary-dark">{{ $item->tanggal_mulai->format('d M Y') }} &ndash; {{ $item->tanggal_selesai->format('d M Y') }}</strong> ({{ $item->jumlah_hari }} hari)</span>
                            <span>Penyewa: <strong class="text-primary-dark">{{ $item->nama_penyewa }}</strong></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between md:justify-end gap-4 pt-3 md:pt-0 border-t md:border-t-0 border-muted/20">
                        <div class="text-left md:text-right">
                            <span class="block text-[11px] text-muted">Total Biaya</span>
                            <span class="text-lg font-extrabold text-primary">
                                Rp{{ number_format((float) $item->total_harga, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($item->status === 'menunggu')
                                @if (! $item->pembayaran)
                                    <a href="{{ route('pembayaran.pengunjung.create', ['jenis' => 'sewa', 'id' => $item->id]) }}" class="px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition">
                                        Bayar
                                    </a>
                                @elseif ($item->pembayaran->status === 'ditolak')
                                    <a href="{{ route('pembayaran.pengunjung.create', ['jenis' => 'sewa', 'id' => $item->id]) }}" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm transition">
                                        Unggah Ulang Bukti
                                    </a>
                                @elseif ($item->pembayaran->status === 'menunggu')
                                    <span class="px-3 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-semibold">
                                        Bukti Menunggu Verifikasi
                                    </span>
                                @endif
                            @endif

                            <a href="{{ route('penyewaan.pengunjung.show', $item) }}" class="px-4 py-2.5 rounded-xl bg-canvas hover:bg-canvas text-primary border border-muted/30 text-xs font-bold transition">
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-muted/30 p-12 text-center shadow-sm">
                    <p class="text-base font-bold text-primary-dark">Belum ada riwayat penyewaan</p>
                    <p class="text-xs text-muted mt-1">Jelajahi daftar aula dan penginapan kami untuk mengajukan penyewaan.</p>
                    <a href="{{ route('sewa.index') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-primary text-white text-xs font-bold shadow-sm">
                        Lihat Aula &amp; Penginapan
                    </a>
                </div>
            @endforelse
        </div>

        @if ($penyewaans->hasPages())
            <div class="mt-6">
                {{ $penyewaans->links() }}
            </div>
        @endif
    </div>
</x-public-layout>
