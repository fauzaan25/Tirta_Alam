<x-dashboard-layout>
    <x-slot:header>
        Detail &amp; Verifikasi Pembayaran
    </x-slot>

    @php
        $badgeClass = match ($pembayaran->status) {
            'menunggu' => 'bg-amber-100 text-amber-800 border-amber-200',
            'diverifikasi' => 'bg-canvas text-primary border-muted/30',
            'ditolak' => 'bg-red-100 text-red-700 border-red-200',
            default => 'bg-canvas text-primary-dark border-muted/30',
        };
    @endphp

    <div class="max-w-5xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('pembayaran.index') }}" class="inline-flex items-center text-xs text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Pembayaran
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Kolom Kiri: Detail Pembayaran & Pratinjau Bukti -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Info Pembayaran -->
                <div class="bg-white rounded-2xl border border-muted/30 shadow-sm overflow-hidden">
                    <div class="px-6 py-5 bg-primary text-white flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-[11px] uppercase tracking-wider text-canvas font-semibold">{{ $pembayaran->jenis_transaksi }}</span>
                            <h2 class="text-xl font-mono font-extrabold">{{ $pembayaran->kode_transaksi }}</h2>
                        </div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClass }}">
                            {{ $pembayaran->status_label }}
                        </span>
                    </div>

                    <div class="p-6 space-y-4 text-sm">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                                <span class="block text-[11px] text-muted">Pelanggan</span>
                                <span class="block font-bold text-primary-dark mt-0.5">{{ $pembayaran->nama_pelanggan }}</span>
                            </div>
                            <div class="p-3.5 rounded-xl bg-canvas border border-muted/30">
                                <span class="block text-[11px] text-muted">Metode &amp; Waktu Bayar</span>
                                <span class="block font-bold text-primary-dark mt-0.5">{{ $pembayaran->metode_label }}</span>
                                <span class="block text-[11px] text-muted">{{ $pembayaran->tanggal_bayar ? $pembayaran->tanggal_bayar->format('d M Y H:i') : '-' }} WIB</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-canvas border border-muted/30 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-primary">Nominal Pembayaran</span>
                            <span class="text-2xl font-extrabold text-primary">
                                Rp{{ number_format((float) $pembayaran->jumlah, 0, ',', '.') }}
                            </span>
                        </div>

                        @if ($pembayaran->catatan)
                            <div class="p-3.5 rounded-xl bg-canvas border border-muted/30 text-xs">
                                <span class="block font-bold text-primary-dark mb-0.5">Catatan:</span>
                                <p class="text-muted">{{ $pembayaran->catatan }}</p>
                            </div>
                        @endif

                        <!-- Tautan ke Transaksi Terkait -->
                        @if ($pembayaran->payable instanceof \App\Models\PembelianTiket)
                            <div class="pt-3 border-t border-muted/20 flex items-center justify-between text-xs">
                                <span class="text-muted">Status Pembelian Tiket: <strong class="text-primary-dark">{{ $pembayaran->payable->status_label }}</strong></span>
                                <a href="{{ route('pembelian-tiket.show', $pembayaran->payable) }}" class="text-primary font-semibold hover:underline">Lihat Detail Tiket &rarr;</a>
                            </div>
                        @elseif ($pembayaran->payable instanceof \App\Models\Penyewaan)
                            <div class="pt-3 border-t border-muted/20 flex items-center justify-between text-xs">
                                <span class="text-muted">Status Penyewaan: <strong class="text-primary-dark">{{ $pembayaran->payable->status_label }}</strong></span>
                                <a href="{{ route('penyewaan.show', $pembayaran->payable) }}" class="text-primary font-semibold hover:underline">Lihat Detail Penyewaan &rarr;</a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Pratinjau Bukti Pembayaran -->
                <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-6">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <h3 class="text-sm font-bold text-primary-dark">Pratinjau Bukti Pembayaran</h3>
                        @if ($pembayaran->bukti_pembayaran)
                            <a href="{{ route('pembayaran.bukti', $pembayaran) }}" target="_blank" class="text-xs font-semibold text-primary hover:underline">
                                Buka di Tab Baru &rarr;
                            </a>
                        @endif
                    </div>

                    @if (! $pembayaran->bukti_pembayaran)
                        <div class="p-6 rounded-xl bg-canvas border border-dashed border-muted/40 text-center text-xs text-muted">
                            <p class="font-semibold text-primary-dark">Pembayaran Tunai Langsung di Loket</p>
                            <p class="mt-1">Transaksi ini dicatat langsung sebagai pembayaran tunai tanpa unggahan file bukti.</p>
                        </div>
                    @elseif ($pembayaran->is_pdf)
                        <div class="space-y-3">
                            <iframe src="{{ route('pembayaran.bukti', $pembayaran) }}" class="w-full h-96 rounded-xl border border-muted/30" title="Pratinjau Bukti PDF"></iframe>
                        </div>
                    @else
                        <div class="bg-canvas rounded-xl border border-muted/30 p-3 flex justify-center">
                            <img src="{{ route('pembayaran.bukti', $pembayaran) }}" alt="Bukti pembayaran {{ $pembayaran->kode_transaksi }}" class="max-h-[460px] w-auto rounded-lg object-contain shadow-sm">
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kolom Kanan: Panel Aksi Verifikasi & Tolak -->
            <div class="lg:col-span-5 space-y-5">
                @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
                    @if ($pembayaran->status === 'menunggu')
                        <!-- Panel Verifikasi -->
                        <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-5">
                            <h3 class="text-sm font-bold text-primary-dark mb-1">Verifikasi Pembayaran</h3>
                            <p class="text-xs text-muted mb-4">
                                Jika bukti dan nominal sudah sesuai, klik <strong>Verifikasi</strong>. Status {{ $pembayaran->jenis_transaksi }} akan otomatis diperbarui menjadi <strong>{{ $pembayaran->payable instanceof \App\Models\PembelianTiket ? 'Terverifikasi' : 'Terkonfirmasi' }}</strong>.
                            </p>

                            <form method="POST" action="{{ route('pembayaran.verifikasi', $pembayaran) }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-3.5">
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="catatan_verifikasi" class="block text-xs font-semibold text-primary-dark mb-1.5">Catatan Verifikasi (Opsional)</label>
                                    <input type="text" name="catatan" id="catatan_verifikasi" placeholder="Contoh: Dana masuk ke rekening BRI" class="block w-full px-3.5 py-2.5 border border-muted/30 rounded-xl text-xs text-primary-dark shadow-sm transition focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary">
                                </div>

                                <button type="submit" :disabled="submitting" onclick="return confirm('Verifikasi pembayaran sebesar Rp{{ number_format((float) $pembayaran->jumlah, 0, ',', '.') }}?');" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition disabled:opacity-70">
                                    <span x-text="submitting ? 'Memverifikasi...' : 'Verifikasi Pembayaran'">Verifikasi Pembayaran</span>
                                </button>
                            </form>
                        </div>

                        <!-- Panel Tolak dengan Catatan Wajib -->
                        <div class="bg-white rounded-2xl border border-red-200/80 shadow-sm p-5">
                            <h3 class="text-sm font-bold text-red-800 mb-1">Tolak Pembayaran</h3>
                            <p class="text-xs text-muted mb-4">
                                Jika bukti buram, nominal kurang, atau dana belum masuk, tolak dengan memberikan catatan jelas agar pengunjung dapat mengunggah ulang.
                            </p>

                            <form method="POST" action="{{ route('pembayaran.tolak', $pembayaran) }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-3.5">
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="catatan_tolak" class="block text-xs font-semibold text-primary-dark mb-1.5">
                                        Catatan Alasan Penolakan <span class="text-red-500">*</span>
                                    </label>
                                    <textarea name="catatan" id="catatan_tolak" rows="3" required placeholder="Contoh: Bukti transfer tidak terbaca / nominal kurang Rp10.000" class="block w-full px-3.5 py-2.5 border border-muted/30 rounded-xl text-xs text-primary-dark shadow-sm transition focus:outline-none focus:ring-2 focus:ring-red-500/20 focus:border-red-500">{{ old('catatan') }}</textarea>
                                    @error('catatan')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit" :disabled="submitting" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm transition disabled:opacity-70">
                                    <span x-text="submitting ? 'Memproses...' : 'Tolak Pembayaran'">Tolak Pembayaran</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-5 text-xs space-y-2">
                            <p class="font-bold text-primary-dark text-sm">Riwayat Verifikasi</p>
                            <p class="text-muted">Status: <strong class="text-primary-dark">{{ $pembayaran->status_label }}</strong></p>
                            <p class="text-muted">Diproses oleh: <strong class="text-primary-dark">{{ $pembayaran->petugasVerifikasi?->nama ?? '-' }}</strong></p>
                            <p class="text-muted">Waktu diperbarui: {{ $pembayaran->updated_at ? $pembayaran->updated_at->format('d M Y H:i') : '-' }} WIB</p>
                        </div>
                    @endif

                    @if (Auth::user()->isAdmin() && $pembayaran->status !== 'diverifikasi')
                        <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-5">
                            <h3 class="text-sm font-bold text-red-700 mb-1">Hapus Data Pembayaran</h3>
                            <p class="text-xs text-muted mb-3">Aksi khusus Admin untuk menghapus catatan pembayaran beserta file buktinya.</p>
                            <form method="POST" action="{{ route('pembayaran.destroy', $pembayaran) }}" onsubmit="return confirm('Yakin ingin menghapus catatan pembayaran ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full py-2 px-4 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold transition">
                                    Hapus Pembayaran
                                </button>
                            </form>
                        </div>
                    @elseif (Auth::user()->isAdmin())
                        <div class="bg-canvas rounded-2xl border border-primary/20 p-5 text-xs text-primary-dark">
                            <p class="font-bold mb-1">Pembayaran Terkunci</p>
                            <p class="text-muted">Pembayaran berstatus diverifikasi tidak dapat dihapus secara mandiri. Data pembayaran hanya ikut terhapus bersama transaksi induk oleh Admin.</p>
                        </div>
                    @endif
                @else
                    <div class="bg-amber-50 rounded-2xl border border-amber-200 p-5 text-xs text-amber-900">
                        <p class="font-bold mb-1">Mode Pantau (Owner)</p>
                        <p>Akun Owner hanya dapat melihat data pembayaran dan pratinjau bukti tanpa tombol verifikasi, tolak, atau hapus.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-dashboard-layout>
