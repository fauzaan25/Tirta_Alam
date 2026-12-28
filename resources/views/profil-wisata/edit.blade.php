<x-dashboard-layout>
    <x-slot:header>
        Ubah Informasi Profil Wisata
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('profil-wisata.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Profil Wisata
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
                    <h3 class="text-base font-bold text-primary-dark">Form Ubah Informasi Wisata</h3>
                    <p class="text-xs text-muted mt-0.5">Perbarui konten atau ganti gambar pendukung yang tampil di halaman publik.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profil-wisata.update', $profilWisata) }}" enctype="multipart/form-data"
                x-data="{ previewUrl: null, fileName: '', submitting: false }"
                @submit="submitting = true"
                class="p-6 sm:p-7 space-y-6">
                @csrf
                @method('PUT')

                <!-- Bagian 1: Rincian Konten -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </span>
                        <h4 class="text-sm font-bold text-primary-dark">Rincian Artikel / Konten</h4>
                    </div>

                    <div>
                        <label for="judul" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                            Judul Informasi <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="judul" id="judul" value="{{ old('judul', $profilWisata->judul) }}" required
                            class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('judul') ? 'border-red-400' : 'border-muted/30' }}">
                        @error('judul')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="kategori" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Kategori <span class="text-red-500">*</span>
                            </label>
                            <select name="kategori" id="kategori" required
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('kategori') ? 'border-red-400' : 'border-muted/30' }}">
                                @foreach ($kategoriList as $key => $label)
                                    <option value="{{ $key }}" {{ old('kategori', $profilWisata->kategori) === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('kategori')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="urutan" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Urutan Tampil
                            </label>
                            <input type="number" name="urutan" id="urutan" value="{{ old('urutan', $profilWisata->urutan) }}" min="0" max="9999"
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('urutan') ? 'border-red-400' : 'border-muted/30' }}">
                            @error('urutan')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="isi" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                            Deskripsi / Isi Konten <span class="text-red-500">*</span>
                        </label>
                        <textarea name="isi" id="isi" rows="5" required
                            class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('isi') ? 'border-red-400' : 'border-muted/30' }}">{{ old('isi', $profilWisata->isi) }}</textarea>
                        @error('isi')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Bagian 2: Gambar Pendukung -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </span>
                        <h4 class="text-sm font-bold text-primary-dark">Foto / Gambar Pendukung</h4>
                    </div>

                    @if ($profilWisata->gambar)
                        <div class="p-4 bg-canvas rounded-xl border border-muted/30 flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <img src="{{ asset('storage/' . $profilWisata->gambar) }}" alt="{{ $profilWisata->judul }}" class="h-24 w-36 object-cover rounded-lg border border-muted/30 shadow-sm shrink-0">
                            <div class="text-xs text-muted space-y-2">
                                <p class="font-bold text-primary-dark">Gambar tersimpan saat ini.</p>
                                <p class="text-[11px] text-muted">Unggah file baru di bawah ini jika ingin mengganti gambar.</p>
                                <label class="inline-flex items-center gap-2 text-red-600 font-semibold cursor-pointer">
                                    <input type="checkbox" name="hapus_gambar" value="1" class="rounded border-muted/40 text-red-600 focus:ring-red-500/30">
                                    <span>Hapus gambar saat ini</span>
                                </label>
                            </div>
                        </div>
                    @endif

                    <label for="gambar" class="block rounded-2xl border-2 border-dashed {{ $errors->has('gambar') ? 'border-red-300 bg-red-50/30' : 'border-muted/40 hover:border-primary hover:bg-canvas bg-canvas' }} p-5 text-center cursor-pointer transition">
                        <p class="text-xs font-bold text-primary-dark" x-text="fileName ? fileName : 'Klik untuk mengunggah gambar pengganti (opsional)'"></p>
                        <p class="text-[11px] text-muted mt-0.5">Kosongkan jika tetap menggunakan gambar lama &bull; JPG, JPEG, PNG, WEBP (maks. 2 MB)</p>
                        <input type="file" name="gambar" id="gambar" accept="image/jpeg,image/png,image/webp"
                            @change="const f = $event.target.files[0]; fileName = f ? f.name : ''; previewUrl = f ? URL.createObjectURL(f) : null"
                            class="sr-only">
                    </label>
                    @error('gambar')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <template x-if="previewUrl">
                        <div class="p-3 rounded-xl bg-canvas border border-muted/30">
                            <p class="text-[11px] font-semibold text-primary mb-2">Pratinjau Gambar Baru:</p>
                            <img :src="previewUrl" alt="Pratinjau baru" class="h-44 w-auto rounded-xl border border-muted/30 object-cover shadow-sm">
                        </div>
                    </template>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-5 border-t border-muted/20">
                    <a href="{{ route('profil-wisata.index') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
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