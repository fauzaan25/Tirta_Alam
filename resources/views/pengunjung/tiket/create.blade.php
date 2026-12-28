<x-public-layout>
    <x-slot:title>
        Beli Tiket Masuk Online - Taman Wisata Tirta Alam
    </x-slot>

    <!-- Resort Hero Header -->
    <section class="relative bg-primary-dark text-white overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 rounded-full bg-canvas blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 w-72 h-72 rounded-full bg-canvas blur-3xl"></div>

        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <a href="{{ route('pembelian-tiket.pengunjung.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-canvas hover:text-white mb-4 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Riwayat Tiket Saya
            </a>

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-white/10 text-canvas border border-white/15 backdrop-blur-sm mb-3">
                        <svg class="w-3.5 h-3.5 text-canvas" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                        </svg>
                        Pemesanan E-Tiket Online
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">Beli Tiket Masuk Online</h1>
                    <p class="text-sm text-canvas mt-1.5 max-w-xl">
                        Pilih kategori tiket, tentukan jumlah pengunjung, dan jadwalkan kunjungan Anda. Kode e-tiket unik diterbitkan seketika.
                    </p>
                </div>

                <div class="hidden sm:flex items-center gap-2 text-xs text-canvas bg-white/10 border border-white/15 rounded-xl px-4 py-2.5 backdrop-blur-sm shrink-0">
                    <svg class="w-4 h-4 text-canvas" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Buka 08.00 &ndash; 17.00 WIB</span>
                </div>
            </div>
        </div>
    </section>

    @php
        // Siapkan data tiket aktif untuk ringkasan real-time (Alpine.js)
        $hargaMap = $tikets->mapWithKeys(fn ($t) => [$t->id => (float) $t->harga]);
        $namaMap = $tikets->mapWithKeys(fn ($t) => [$t->id => $t->nama_tiket]);
        $keteranganMap = $tikets->mapWithKeys(fn ($t) => [$t->id => $t->keterangan ?: 'Berlaku untuk kunjungan harian pada jam operasional.']);
        $defaultTiketId = old('tiket_id', $selectedTiketId ?: ($tikets->first()?->id ?? ''));
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        @if ($tikets->isEmpty())
            <div class="bg-white rounded-2xl border border-muted/30 p-10 text-center shadow-sm">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-canvas text-muted flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                    </svg>
                </div>
                <p class="text-base font-bold text-primary-dark">Belum ada jenis tiket aktif yang tersedia saat ini.</p>
                <p class="text-xs text-muted mt-1">Silakan hubungi pengelola atau cek kembali secara berkala.</p>
                <a href="{{ route('tiket.info') }}" class="inline-flex items-center mt-5 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-semibold shadow-sm transition">
                    Kembali ke Informasi Tiket
                </a>
            </div>
        @else
            <div x-data="{
                    tiketId: '{{ $defaultTiketId }}',
                    jumlah: {{ (int) old('jumlah', 1) }},
                    tanggalKunjungan: '{{ old('tanggal_kunjungan', today()->toDateString()) }}',
                    submitting: false,
                    hargaMap: @js($hargaMap),
                    namaMap: @js($namaMap),
                    keteranganMap: @js($keteranganMap),
                    get hargaSatuan() {
                        return Number(this.hargaMap[this.tiketId] ?? 0);
                    },
                    get qtyValid() {
                        const n = parseInt(this.jumlah, 10);
                        return isNaN(n) || n < 1 ? 1 : n;
                    },
                    get totalHarga() {
                        return this.hargaSatuan * this.qtyValid;
                    },
                    kurang() {
                        if (this.qtyValid > 1) this.jumlah = this.qtyValid - 1;
                    },
                    tambah() {
                        if (this.qtyValid < 500) this.jumlah = this.qtyValid + 1;
                    },
                    formatRupiah(nilai) {
                        return 'Rp' + new Intl.NumberFormat('id-ID').format(nilai);
                    },
                    formatTanggal(iso) {
                        if (!iso) return '-';
                        const d = new Date(iso + 'T00:00:00');
                        if (isNaN(d.getTime())) return iso;
                        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
                    }
                }" class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

                <!-- Kartu Form Pemesanan -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-muted/30 shadow-sm overflow-hidden">
                    <div class="px-6 py-5 bg-canvas border-b border-muted/20 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-primary-dark">Formulir Pemesanan Tiket</h2>
                                <p class="text-xs text-muted">Pemesan: <strong class="text-primary">{{ Auth::user()->nama }}</strong></p>
                            </div>
                        </div>
                        <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-canvas text-primary border border-muted/30">
                            Langkah 1 dari 2
                        </span>
                    </div>

                    <form method="POST" action="{{ route('pembelian-tiket.pengunjung.store') }}" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                        @csrf

                        <!-- Bagian 1: Pilihan Jenis Tiket -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                                <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-primary-dark">Pilihan Kategori Tiket</h3>
                                    <p class="text-[11px] text-muted">Seluruh tiket sudah termasuk premi asuransi dan akses 4 kolam alami.</p>
                                </div>
                            </div>

                            <div>
                                <label for="tiket_id" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                    Jenis Tiket <span class="text-red-500">*</span>
                                </label>
                                <select name="tiket_id" id="tiket_id" x-model="tiketId" required
                                    class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tiket_id') ? 'border-red-400' : 'border-muted/30' }}">
                                    @foreach ($tikets as $tiket)
                                        <option value="{{ $tiket->id }}">
                                            {{ $tiket->nama_tiket }} — {{ (float) $tiket->harga <= 0 ? 'Gratis (Rp0)' : 'Rp' . number_format((float) $tiket->harga, 0, ',', '.') . ' / orang' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('tiket_id')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror

                                <!-- Info Singkat Tiket Terpilih -->
                                <div class="mt-3 p-3.5 rounded-xl bg-canvas border border-muted/30 text-xs text-muted flex items-start gap-2.5">
                                    <svg class="w-4 h-4 text-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span x-text="keteranganMap[tiketId] || ''"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 2: Detail Kunjungan (Grid 2 Kolom) -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                                <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-primary-dark">Jumlah &amp; Tanggal Kunjungan</h3>
                                    <p class="text-[11px] text-muted">Pilih tanggal hari ini atau mendatang serta jumlah pengunjung.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <!-- Jumlah Pengunjung dengan Stepper Halus -->
                                <div>
                                    <label for="jumlah" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Jumlah Pengunjung <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="kurang()" aria-label="Kurangi jumlah" class="w-10 h-10 rounded-xl border border-muted/30 bg-canvas hover:bg-canvas hover:border-primary text-primary-dark font-bold text-base flex items-center justify-center transition shrink-0">
                                            &minus;
                                        </button>
                                        <input type="number" name="jumlah" id="jumlah" x-model.number="jumlah" min="1" max="500" required
                                            class="block w-full px-3.5 py-2.5 text-center font-bold bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition duration-150 focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('jumlah') ? 'border-red-400' : 'border-muted/30' }}">
                                        <button type="button" @click="tambah()" aria-label="Tambah jumlah" class="w-10 h-10 rounded-xl border border-muted/30 bg-canvas hover:bg-canvas hover:border-primary text-primary-dark font-bold text-base flex items-center justify-center transition shrink-0">
                                            +
                                        </button>
                                    </div>
                                    <p class="mt-1.5 text-[11px] text-muted">Minimal 1 tiket (maks. 500 per transaksi).</p>
                                    @error('jumlah')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Tanggal Kunjungan -->
                                <div>
                                    <label for="tanggal_kunjungan" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Tanggal Kunjungan <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="tanggal_kunjungan" id="tanggal_kunjungan" x-model="tanggalKunjungan" min="{{ today()->toDateString() }}" required
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tanggal_kunjungan') ? 'border-red-400' : 'border-muted/30' }}">
                                    <p class="mt-1.5 text-[11px] text-muted">Tiket berlaku 1x masuk pada tanggal terpilih.</p>
                                    @error('tanggal_kunjungan')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Baris Tombol Aksi -->
                        <div class="pt-5 border-t border-muted/20 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3">
                            <a href="{{ route('tiket.info') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                                Batal
                            </a>
                            <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md active:scale-[0.99] transition duration-150 disabled:opacity-70 disabled:cursor-wait">
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="submitting ? 'Memproses Pesanan...' : 'Buat Pesanan Tiket'">Buat Pesanan Tiket</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Panel Ringkasan Real-Time -->
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-2xl border border-muted/30 shadow-md overflow-hidden sticky top-24">
                        <div class="px-6 py-4 bg-primary text-white flex items-center justify-between">
                            <div>
                                <p class="text-[10px] uppercase tracking-widest text-canvas font-semibold">Estimasi Real-Time</p>
                                <h3 class="text-sm font-bold">Ringkasan Pembelian</h3>
                            </div>
                            <svg class="w-5 h-5 text-canvas" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="space-y-3 text-xs">
                                <div class="flex justify-between gap-3">
                                    <span class="text-muted">Jenis Tiket</span>
                                    <span class="font-bold text-primary-dark text-right" x-text="namaMap[tiketId] || '-'"></span>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <span class="text-muted">Tanggal Kunjungan</span>
                                    <span class="font-semibold text-primary text-right" x-text="formatTanggal(tanggalKunjungan)"></span>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <span class="text-muted">Harga Satuan</span>
                                    <span class="font-semibold text-primary-dark" x-text="formatRupiah(hargaSatuan)"></span>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <span class="text-muted">Jumlah Pengunjung</span>
                                    <span class="font-semibold text-primary-dark" x-text="qtyValid + ' orang'"></span>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-dashed border-muted/30 flex items-baseline justify-between">
                                <div>
                                    <span class="block text-xs font-bold text-primary-dark">Total Pembayaran</span>
                                    <span class="block text-[11px] text-muted">Termasuk asuransi pengunjung</span>
                                </div>
                                <span class="text-2xl font-extrabold text-primary tracking-tight" x-text="formatRupiah(totalHarga)"></span>
                            </div>

                            <div class="p-3.5 rounded-xl bg-canvas border border-muted/30 text-[11px] text-primary-dark leading-relaxed flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                                <span>
                                    Setelah pesanan dibuat, Anda akan langsung menerima <strong>Kode E-Tiket Unik</strong> dengan status awal <strong>Menunggu</strong> hingga bukti pembayaran diverifikasi kasir.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-public-layout>
