<x-dashboard-layout>
    <x-slot:header>
        Detail Pembelian Tiket
    </x-slot>

    @php
        $badgeClass = match ($pembelianTiket->status) {
            'menunggu' => 'bg-amber-100 text-amber-800 border-amber-200',
            'terverifikasi' => 'bg-canvas text-primary border-muted/30',
            'selesai' => 'bg-canvas text-primary border-muted/30',
            'dibatalkan' => 'bg-red-100 text-red-700 border-red-200',
            default => 'bg-canvas text-primary-dark border-muted/30',
        };
    @endphp

    <div class="max-w-4xl mx-auto">
        <!-- Tombol Kembali & Cetak -->
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('pembelian-tiket.index') }}" class="inline-flex items-center text-xs text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Pembelian Tiket
            </a>

            @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
                <a href="{{ route('pembelian-tiket.cetak', $pembelianTiket) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary hover:bg-primary-dark text-white text-xs font-semibold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    Cetak Tiket / Struk
                </a>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Kartu Informasi Utama -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-muted/30 shadow-sm overflow-hidden">
                <div class="px-6 py-5 bg-primary text-white flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] uppercase tracking-wider text-canvas font-semibold">Kode Tiket</span>
                        <h2 class="text-2xl font-mono font-extrabold tracking-wide">{{ $pembelianTiket->kode_tiket }}</h2>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClass }}">
                        {{ $pembelianTiket->status_label }}
                    </span>
                </div>

                <div class="p-6 space-y-4 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Nama Pembeli</span>
                            <span class="block font-bold text-primary-dark mt-0.5">{{ $pembelianTiket->nama_pembeli }}</span>
                            @if ($pembelianTiket->user)
                                <span class="block text-[11px] text-muted mt-0.5">{{ $pembelianTiket->user->email }}</span>
                            @else
                                <span class="block text-[11px] text-purple-700 mt-0.5">Pengunjung Walk-in (Tanpa Akun)</span>
                            @endif
                        </div>

                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Tanggal Kunjungan</span>
                            <span class="block font-bold text-primary mt-0.5">{{ $pembelianTiket->tanggal_kunjungan->format('d F Y') }}</span>
                            <span class="block text-[11px] text-muted mt-0.5">Sumber: <strong class="uppercase">{{ $pembelianTiket->sumber }}</strong></span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Jenis Tiket</span>
                            <span class="block font-bold text-primary-dark mt-0.5">{{ $pembelianTiket->tiket?->nama_tiket ?? '-' }}</span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Jumlah Pengunjung</span>
                            <span class="block font-bold text-primary-dark mt-0.5">{{ $pembelianTiket->jumlah }} Orang</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-canvas border border-muted/30 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-primary">Total Harga</span>
                        <span class="text-2xl font-extrabold text-primary">
                            Rp{{ number_format((float) $pembelianTiket->total_harga, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="pt-3 border-t border-muted/20 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                        <span>Diinput oleh: <strong class="text-primary-dark">{{ $pembelianTiket->petugasKasir?->nama ?? '-' }}</strong></span>
                        <span>Waktu Catat: {{ $pembelianTiket->created_at->format('d M Y H:i') }} WIB</span>
                    </div>
                </div>
            </div>

            <!-- Panel Aksi Status (Admin & Kasir) / Info Read-Only (Owner) -->
            <div class="lg:col-span-4 space-y-4">
                @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
                    <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-5">
                        <h3 class="text-sm font-bold text-primary-dark mb-1">Verifikasi &amp; Ubah Status</h3>
                        <p class="text-xs text-muted mb-4">Perbarui status transaksi tiket sesuai kondisi verifikasi atau kehadiran di loket.</p>
                        @if ($pembelianTiket->status === 'menunggu')
                            <p class="text-xs text-primary bg-canvas rounded-lg p-2.5 mb-3">Status <strong>Terverifikasi / Lunas</strong> hanya dapat diberikan melalui verifikasi pembayaran atau pencatatan pembayaran tunai.</p>
                        @endif

                        @if (count($statusList) > 1)
                        <form method="POST" action="{{ route('pembelian-tiket.update-status', $pembelianTiket) }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="status" class="block text-xs font-semibold text-primary-dark mb-1.5">Status Tiket</label>
                                <select name="status" id="status" required class="block w-full px-3.5 py-2.5 border border-muted/30 rounded-xl text-sm text-primary-dark shadow-sm transition focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary">
                                    @foreach ($statusList as $key => $label)
                                        <option value="{{ $key }}" {{ $pembelianTiket->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" :disabled="submitting" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition disabled:opacity-70">
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Status Baru'">Simpan Status Baru</span>
                            </button>
                        </form>
                        @else
                            <p class="text-xs text-muted bg-canvas rounded-lg p-3">Status transaksi sudah final (<strong>{{ $pembelianTiket->status_label }}</strong>) dan tidak dapat diubah lagi.</p>
                        @endif
                    </div>

                    @if (Auth::user()->isAdmin())
                        <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-5">
                            <h3 class="text-sm font-bold text-red-700 mb-1">Hapus Transaksi</h3>
                            <p class="text-xs text-muted mb-3">Aksi khusus Admin untuk menghapus data transaksi tiket yang tidak valid.</p>
                            <form method="POST" action="{{ route('pembelian-tiket.destroy', $pembelianTiket) }}" onsubmit="return confirm('Yakin ingin menghapus transaksi {{ $pembelianTiket->kode_tiket }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full py-2 px-4 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold transition">
                                    Hapus Pembelian Tiket
                                </button>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="bg-amber-50 rounded-2xl border border-amber-200 p-5 text-xs text-amber-900">
                        <p class="font-bold mb-1">Mode Pantau (Owner)</p>
                        <p>Akun Owner hanya dapat melihat data transaksi secara read-only tanpa tombol ubah status, cetak struk, atau hapus.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-dashboard-layout>
