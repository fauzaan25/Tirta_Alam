<x-dashboard-layout>
    <x-slot:header>
        Detail Penyewaan Aula &amp; Penginapan
    </x-slot>

    @php
        $badgeClass = match ($penyewaan->status) {
            'menunggu' => 'bg-amber-100 text-amber-800 border-amber-200',
            'terkonfirmasi' => 'bg-canvas text-primary border-muted/30',
            'selesai' => 'bg-canvas text-primary border-muted/30',
            'dibatalkan' => 'bg-red-100 text-red-700 border-red-200',
            default => 'bg-canvas text-primary-dark border-muted/30',
        };
    @endphp

    <div class="max-w-4xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('penyewaan.index') }}" class="inline-flex items-center text-xs text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Penyewaan
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Informasi Utama -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-muted/30 shadow-sm overflow-hidden">
                <div class="px-6 py-5 bg-primary text-white flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] uppercase tracking-wider text-canvas font-semibold">Kode Penyewaan</span>
                        <h2 class="text-2xl font-mono font-extrabold tracking-wide">{{ $penyewaan->kode_sewa }}</h2>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClass }}">
                        {{ $penyewaan->status_label }}
                    </span>
                </div>

                <div class="p-6 space-y-4 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Nama Penyewa</span>
                            <span class="block font-bold text-primary-dark mt-0.5">{{ $penyewaan->nama_penyewa }}</span>
                            <span class="block text-xs text-muted mt-0.5">{{ $penyewaan->no_telepon }}</span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Unit Fasilitas</span>
                            <span class="block font-bold text-primary mt-0.5">{{ $penyewaan->fasilitasSewa?->nama ?? '-' }}</span>
                            <span class="block text-[11px] uppercase font-semibold text-muted mt-0.5">{{ $penyewaan->fasilitasSewa?->jenis ?? '-' }}</span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Tanggal Sewa</span>
                            <span class="block font-bold text-primary-dark mt-0.5">
                                {{ $penyewaan->tanggal_mulai->format('d M Y') }} &ndash; {{ $penyewaan->tanggal_selesai->format('d M Y') }}
                            </span>
                            <span class="block text-[11px] text-muted mt-0.5">Durasi: {{ $penyewaan->jumlah_hari }} hari</span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                            <span class="block text-[11px] text-muted">Sumber &amp; Pencatat</span>
                            <span class="block font-bold text-primary-dark mt-0.5 uppercase">{{ $penyewaan->sumber }}</span>
                            <span class="block text-[11px] text-muted mt-0.5">Diinput oleh: {{ $penyewaan->petugasKasir?->nama ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-canvas border border-muted/30 flex items-center justify-between">
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wider text-primary">Total Biaya Sewa</span>
                            <span class="block text-[11px] text-primary">
                                Rp{{ number_format((float) ($penyewaan->fasilitasSewa?->harga ?? 0), 0, ',', '.') }} &times; {{ $penyewaan->jumlah_hari }} hari
                            </span>
                        </div>
                        <span class="text-2xl font-extrabold text-primary">
                            Rp{{ number_format((float) $penyewaan->total_harga, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Panel Aksi -->
            <div class="lg:col-span-4 space-y-4">
                @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
                    <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-5">
                        <h3 class="text-sm font-bold text-primary-dark mb-1">Ubah Status Penyewaan</h3>
                        <p class="text-xs text-muted mb-4">Konfirmasi jadwal, tandai selesai, atau batalkan penyewaan.</p>
                        @if ($penyewaan->status === 'menunggu')
                            <p class="text-xs text-primary bg-canvas rounded-lg p-2.5 mb-3">Status <strong>Terkonfirmasi</strong> hanya dapat diberikan melalui verifikasi pembayaran atau pencatatan pembayaran tunai.</p>
                        @endif

                        @if (count($statusList) > 1)
                        <form method="POST" action="{{ route('penyewaan.update-status', $penyewaan) }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="status" class="block text-xs font-semibold text-primary-dark mb-1.5">Status</label>
                                <select name="status" id="status" required class="block w-full px-3.5 py-2.5 border border-muted/30 rounded-xl text-sm text-primary-dark shadow-sm transition focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary">
                                    @foreach ($statusList as $key => $label)
                                        <option value="{{ $key }}" {{ $penyewaan->status === $key ? 'selected' : '' }}>{{ $label }}</option>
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
                            <p class="text-xs text-muted bg-canvas rounded-lg p-3">Status penyewaan sudah final (<strong>{{ $penyewaan->status_label }}</strong>) dan tidak dapat diubah lagi.</p>
                        @endif
                    </div>

                    @if (Auth::user()->isAdmin())
                        <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-5">
                            <h3 class="text-sm font-bold text-red-700 mb-1">Hapus Data Penyewaan</h3>
                            <p class="text-xs text-muted mb-3">Aksi khusus Admin untuk menghapus data penyewaan.</p>
                            <form method="POST" action="{{ route('penyewaan.destroy', $penyewaan) }}" onsubmit="return confirm('Yakin ingin menghapus penyewaan {{ $penyewaan->kode_sewa }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full py-2 px-4 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold transition">
                                    Hapus Penyewaan
                                </button>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="bg-amber-50 rounded-2xl border border-amber-200 p-5 text-xs text-amber-900">
                        <p class="font-bold mb-1">Mode Pantau (Owner)</p>
                        <p>Akun Owner hanya memiliki akses lihat (read-only) tanpa tombol ubah status atau hapus.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-dashboard-layout>
