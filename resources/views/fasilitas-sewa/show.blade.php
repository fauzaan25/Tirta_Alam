<x-dashboard-layout>
    <x-slot:header>
        Detail Aula &amp; Penginapan
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <!-- Tombol Kembali -->
        <div class="mb-4 flex items-center justify-between gap-2">
            <a href="{{ route('fasilitas-sewa.index') }}" class="inline-flex items-center text-xs text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Aula &amp; Penginapan
            </a>

            @if (Auth::user()->isAdmin())
                <div class="flex items-center gap-2">
                    <a href="{{ route('fasilitas-sewa.edit', $fasilitasSewa) }}" class="px-3.5 py-2 rounded-lg bg-primary hover:bg-primary-dark text-white text-xs font-semibold shadow-sm transition">
                        Ubah Data
                    </a>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-muted/30 shadow-sm overflow-hidden">
            <!-- Banner Header -->
            <div class="px-6 py-6 bg-primary text-white">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/15 text-canvas border border-white/25 uppercase">
                        {{ $fasilitasSewa->jenis === 'aula' ? 'Aula Pertemuan' : 'Penginapan' }}
                    </span>

                    @if ($fasilitasSewa->status_ketersediaan === 'tersedia')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-primary text-canvas border border-canvas/30">
                            <span class="w-2 h-2 rounded-full bg-canvas"></span>
                            Tersedia untuk Disewa
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-500/30 text-red-100 border border-red-300/40">
                            <span class="w-2 h-2 rounded-full bg-red-300"></span>
                            Tidak Tersedia
                        </span>
                    @endif
                </div>

                <h2 class="text-2xl font-extrabold">{{ $fasilitasSewa->nama }}</h2>
                <p class="text-sm text-canvas mt-1">
                    Tarif Sewa: <strong class="text-white text-lg">Rp{{ number_format((float) $fasilitasSewa->harga, 0, ',', '.') }}</strong> / hari
                </p>
            </div>

            <!-- Informasi Detail -->
            <div class="p-6 space-y-6">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted mb-2">Kelengkapan Fasilitas</h3>
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-sm text-primary-dark leading-relaxed whitespace-pre-line">
                        {{ $fasilitasSewa->fasilitas }}
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-muted/20 text-xs">
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30">
                        <span class="block text-muted font-medium">Jenis Unit</span>
                        <span class="block text-sm font-bold text-primary-dark mt-1 capitalize">{{ $fasilitasSewa->jenis }}</span>
                    </div>
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30">
                        <span class="block text-muted font-medium">Riwayat Transaksi Sewa</span>
                        <span class="block text-sm font-bold text-primary-dark mt-1">{{ $fasilitasSewa->penyewaans_count }} kali disewa</span>
                    </div>
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30">
                        <span class="block text-muted font-medium">Terakhir Diperbarui</span>
                        <span class="block text-sm font-bold text-primary-dark mt-1">{{ $fasilitasSewa->updated_at ? $fasilitasSewa->updated_at->format('d M Y H:i') : '-' }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-muted/20">
                    <a href="{{ route('sewa.show', $fasilitasSewa) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:text-primary-dark">
                        Lihat tampilan halaman publik
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                        </svg>
                    </a>

                    <a href="{{ route('fasilitas-sewa.index') }}" class="px-4 py-2 rounded-lg border border-muted/40 text-primary-dark hover:bg-canvas text-xs font-medium transition">
                        Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-dashboard-layout>