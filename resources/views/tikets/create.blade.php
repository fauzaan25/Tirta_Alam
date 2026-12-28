<x-dashboard-layout>
    <x-slot:header>
        Tambah Jenis Tiket Masuk
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('tikets.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Tiket
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
            <div class="px-6 py-5 border-b border-muted/20 bg-canvas flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-primary-dark">Form Tambah Jenis Tiket</h3>
                    <p class="text-xs text-muted mt-0.5">Tambahkan kategori tiket baru beserta tarif masuk, keterangan, dan status ketersediaannya.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('tikets.store') }}" x-data="{ submitting: false }" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                @csrf

                <!-- Bagian 1: Informasi & Harga Tiket (Grid 2 Kolom) -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                            </svg>
                        </span>
                        <h4 class="text-sm font-bold text-primary-dark">Identitas &amp; Tarif Tiket</h4>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="nama_tiket" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Nama Tiket <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama_tiket" id="nama_tiket" value="{{ old('nama_tiket') }}" required placeholder="Contoh: Tiket Masuk Reguler (Dewasa/Anak)"
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('nama_tiket') ? 'border-red-400' : 'border-muted/30' }}">
                            @error('nama_tiket')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="harga" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Harga per Orang (Rp) <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-primary">Rp</span>
                                <input type="number" name="harga" id="harga" value="{{ old('harga', 20000) }}" min="0" step="500" required placeholder="20000"
                                    class="block w-full pl-11 pr-3.5 py-2.5 bg-white border rounded-xl text-sm font-semibold text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('harga') ? 'border-red-400' : 'border-muted/30' }}">
                            </div>
                            <p class="mt-1.5 text-[11px] text-muted">Masukkan 0 untuk tiket gratis (mis. balita &lt; 3 tahun).</p>
                            @error('harga')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="keterangan" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                            Keterangan <span class="text-muted font-normal">(Opsional)</span>
                        </label>
                        <textarea name="keterangan" id="keterangan" rows="4" placeholder="Contoh: Sudah termasuk premi asuransi dan akses ke 4 kolam renang mata air alami."
                            class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('keterangan') ? 'border-red-400' : 'border-muted/30' }}">{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Status Aktif -->
                <div class="p-4 rounded-xl bg-canvas border border-muted/30">
                    <label for="aktif" class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="aktif" id="aktif" value="1" {{ old('aktif', true) ? 'checked' : '' }} class="mt-0.5 rounded border-muted/40 text-primary focus:ring-primary/25">
                        <div>
                            <span class="block text-sm font-bold text-primary-dark">Aktifkan Tiket</span>
                            <span class="block text-xs text-muted mt-0.5">Tiket yang aktif akan tampil di halaman publik serta tersedia di form pembelian online dan loket.</span>
                        </div>
                    </label>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-5 border-t border-muted/20">
                    <a href="{{ route('tikets.index') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                        Batal
                    </a>
                    <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md transition disabled:opacity-70 disabled:cursor-wait">
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Tiket'">Simpan Tiket</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-dashboard-layout>