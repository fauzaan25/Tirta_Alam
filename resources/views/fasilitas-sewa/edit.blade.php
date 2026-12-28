<x-dashboard-layout>
    <x-slot:header>
        Ubah Data Aula / Penginapan
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('fasilitas-sewa.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Aula &amp; Penginapan
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
            <div class="px-6 py-5 border-b border-muted/20 bg-canvas flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-primary-dark">Form Ubah Data Aula / Penginapan</h3>
                    <p class="text-xs text-muted mt-0.5">Perbarui kelengkapan fasilitas, tarif sewa harian, atau status ketersediaan unit.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('fasilitas-sewa.update', $fasilitasSewa) }}" x-data="{ submitting: false }" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                @csrf
                @method('PUT')

                <!-- Bagian 1: Identitas & Tarif -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"></path>
                            </svg>
                        </span>
                        <h4 class="text-sm font-bold text-primary-dark">Kategori, Nama &amp; Tarif Unit</h4>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="jenis" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Jenis Fasilitas <span class="text-red-500">*</span>
                            </label>
                            <select name="jenis" id="jenis" required
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('jenis') ? 'border-red-400' : 'border-muted/30' }}">
                                <option value="aula" {{ old('jenis', $fasilitasSewa->jenis) === 'aula' ? 'selected' : '' }}>Aula</option>
                                <option value="penginapan" {{ old('jenis', $fasilitasSewa->jenis) === 'penginapan' ? 'selected' : '' }}>Penginapan</option>
                            </select>
                            @error('jenis')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="status_ketersediaan" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Status Ketersediaan <span class="text-red-500">*</span>
                            </label>
                            <select name="status_ketersediaan" id="status_ketersediaan" required
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('status_ketersediaan') ? 'border-red-400' : 'border-muted/30' }}">
                                <option value="tersedia" {{ old('status_ketersediaan', $fasilitasSewa->status_ketersediaan) === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                                <option value="tidak_tersedia" {{ old('status_ketersediaan', $fasilitasSewa->status_ketersediaan) === 'tidak_tersedia' ? 'selected' : '' }}>Tidak Tersedia</option>
                            </select>
                            @error('status_ketersediaan')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nama" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Nama Aula / Penginapan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama" id="nama" value="{{ old('nama', $fasilitasSewa->nama) }}" required
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('nama') ? 'border-red-400' : 'border-muted/30' }}">
                            @error('nama')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="harga" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Harga Sewa per Hari (Rp) <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-primary">Rp</span>
                                <input type="number" name="harga" id="harga" value="{{ old('harga', (int) $fasilitasSewa->harga) }}" min="0" step="1000" required
                                    class="block w-full pl-11 pr-3.5 py-2.5 bg-white border rounded-xl text-sm font-semibold text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('harga') ? 'border-red-400' : 'border-muted/30' }}">
                            </div>
                            @error('harga')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Kelengkapan Fasilitas -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"></path>
                            </svg>
                        </span>
                        <h4 class="text-sm font-bold text-primary-dark">Kelengkapan Fasilitas &amp; Kapasitas</h4>
                    </div>

                    <div>
                        <label for="fasilitas" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                            Rincian Fasilitas <span class="text-red-500">*</span>
                        </label>
                        <textarea name="fasilitas" id="fasilitas" rows="5" required
                            class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('fasilitas') ? 'border-red-400' : 'border-muted/30' }}">{{ old('fasilitas', $fasilitasSewa->fasilitas) }}</textarea>
                        @error('fasilitas')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-5 border-t border-muted/20">
                    <a href="{{ route('fasilitas-sewa.index') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                        Batal
                    </a>
                    <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md transition disabled:opacity-70 disabled:cursor-wait">
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-dashboard-layout>