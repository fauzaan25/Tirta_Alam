<x-dashboard-layout>
    <x-slot:header>
        Transaksi Tiket Loket (Walk-in)
    </x-slot>

    @php
        $hargaMap = $tikets->mapWithKeys(fn ($t) => [$t->id => (float) $t->harga]);
        $namaMap = $tikets->mapWithKeys(fn ($t) => [$t->id => $t->nama_tiket]);
        $defaultTiketId = old('tiket_id', $tikets->first()?->id ?? '');
    @endphp

    <div class="max-w-5xl mx-auto">
        <!-- Breadcrumb -->
        <div class="mb-5">
            <a href="{{ route('pembelian-tiket.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Pembelian Tiket
            </a>
        </div>

        @if ($tikets->isEmpty())
            <div class="bg-white rounded-2xl border border-muted/30 p-10 text-center shadow-sm">
                <p class="font-bold text-primary-dark">Tidak ada jenis tiket yang sedang aktif.</p>
                <p class="text-xs text-muted mt-1">Aktifkan minimal satu jenis tiket pada menu Master Tiket terlebih dahulu.</p>
            </div>
        @else
            <div x-data="{
                    tiketId: '{{ $defaultTiketId }}',
                    jumlah: {{ (int) old('jumlah', 1) }},
                    tanggalKunjungan: '{{ old('tanggal_kunjungan', today()->toDateString()) }}',
                    submitting: false,
                    hargaMap: @js($hargaMap),
                    namaMap: @js($namaMap),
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
                    }
                }" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Kartu Form Input Loket -->
                <div class="lg:col-span-8 bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
                    <div class="px-6 py-5 border-b border-muted/20 bg-canvas flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-primary-dark">Form Input Penjualan Tiket di Loket</h3>
                            <p class="text-xs text-muted mt-0.5">Untuk pengunjung langsung (walk-in) tanpa akun. Sumber otomatis <strong>Loket</strong> &amp; status <strong>Terverifikasi</strong>.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pembelian-tiket.loket.store') }}" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                        @csrf

                        <!-- Bagian 1: Identitas & Jenis Tiket (Grid 2 Kolom) -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                                <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                </span>
                                <h4 class="text-sm font-bold text-primary-dark">Data Pembeli &amp; Kategori Tiket</h4>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label for="nama_pembeli" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Nama Pembeli / Perwakilan <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="nama_pembeli" id="nama_pembeli" value="{{ old('nama_pembeli') }}" required autofocus placeholder="Contoh: Bapak Dedi / Umum"
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('nama_pembeli') ? 'border-red-400' : 'border-muted/30' }}">
                                    @error('nama_pembeli')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="tiket_id" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Jenis Tiket (Aktif) <span class="text-red-500">*</span>
                                    </label>
                                    <select name="tiket_id" id="tiket_id" x-model="tiketId" required
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tiket_id') ? 'border-red-400' : 'border-muted/30' }}">
                                        @foreach ($tikets as $tiket)
                                            <option value="{{ $tiket->id }}">
                                                {{ $tiket->nama_tiket }} — {{ (float) $tiket->harga <= 0 ? 'Gratis (Rp0)' : 'Rp' . number_format((float) $tiket->harga, 0, ',', '.') . '/org' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('tiket_id')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 2: Jumlah & Tanggal Kunjungan (Grid 2 Kolom) -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                                <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </span>
                                <h4 class="text-sm font-bold text-primary-dark">Jumlah Pengunjung &amp; Tanggal</h4>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label for="jumlah" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Jumlah Tiket / Pengunjung <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="kurang()" class="w-10 h-10 rounded-xl border border-muted/30 bg-canvas hover:bg-canvas hover:border-primary text-primary-dark font-bold flex items-center justify-center transition shrink-0">&minus;</button>
                                        <input type="number" name="jumlah" id="jumlah" x-model.number="jumlah" min="1" max="500" required
                                            class="block w-full px-3.5 py-2.5 text-center font-bold bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('jumlah') ? 'border-red-400' : 'border-muted/30' }}">
                                        <button type="button" @click="tambah()" class="w-10 h-10 rounded-xl border border-muted/30 bg-canvas hover:bg-canvas hover:border-primary text-primary-dark font-bold flex items-center justify-center transition shrink-0">+</button>
                                    </div>
                                    @error('jumlah')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="tanggal_kunjungan" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Tanggal Kunjungan <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="tanggal_kunjungan" id="tanggal_kunjungan" x-model="tanggalKunjungan" min="{{ today()->toDateString() }}" required
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tanggal_kunjungan') ? 'border-red-400' : 'border-muted/30' }}">
                                    @error('tanggal_kunjungan')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-5 border-t border-muted/20">
                            <a href="{{ route('pembelian-tiket.index') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                                Batal
                            </a>
                            <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md active:scale-[0.99] transition disabled:opacity-70 disabled:cursor-wait">
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="submitting ? 'Menyimpan Transaksi...' : 'Simpan Transaksi Loket'">Simpan Transaksi Loket</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Ringkasan Tagihan Loket Real-Time -->
                <div class="lg:col-span-4 bg-white rounded-2xl border border-muted/30 shadow-md overflow-hidden lg:sticky lg:top-24">
                    <div class="px-5 py-4 bg-primary text-white">
                        <p class="text-[10px] uppercase tracking-widest text-canvas font-semibold">Kalkulasi Loket</p>
                        <h4 class="text-sm font-bold">Ringkasan Tagihan</h4>
                    </div>
                    <div class="p-5 space-y-3 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Tiket</span>
                            <span class="font-bold text-primary-dark text-right" x-text="namaMap[tiketId] || '-'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Harga Satuan</span>
                            <span class="font-semibold text-primary-dark" x-text="formatRupiah(hargaSatuan)"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Jumlah</span>
                            <span class="font-semibold text-primary-dark" x-text="qtyValid + ' orang'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Petugas</span>
                            <span class="font-semibold text-primary-dark">{{ Auth::user()->nama }}</span>
                        </div>

                        <div class="pt-4 border-t border-dashed border-muted/30">
                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-muted">Total Tagihan</span>
                            <span class="block text-2xl font-extrabold text-primary mt-1" x-text="formatRupiah(totalHarga)"></span>
                        </div>

                        <p class="text-[11px] text-muted bg-canvas border border-muted/30 rounded-xl p-3 leading-relaxed">
                            Setelah disimpan, Anda dapat langsung mencetak struk tiket sederhana untuk diserahkan kepada pengunjung.
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-dashboard-layout>
