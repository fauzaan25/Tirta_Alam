<x-dashboard-layout>
    <x-slot:header>
        Kelola Informasi Profil Wisata
    </x-slot>

    <!-- Header & Tombol Aksi -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">Daftar Informasi & Profil Wisata</h2>
            <p class="text-xs text-muted mt-1">Kelola konten profil, fasilitas, wahana, dan informasi umum yang tampil di website publik.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('informasi') }}" target="_blank" class="inline-flex items-center px-3.5 py-2.5 bg-white hover:bg-canvas text-primary-dark border border-muted/40 font-medium text-xs rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                </svg>
                Lihat Halaman Publik
            </a>

            @if (Auth::user()->isAdmin())
                <a href="{{ route('profil-wisata.create') }}" class="inline-flex items-center px-4 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Tambah Informasi Baru
                </a>
            @else
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                    Mode Lihat Saja (Read-Only)
                </span>
            @endif
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-muted/30 shadow-sm">
        <form method="GET" action="{{ route('profil-wisata.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6 lg:col-span-7">
                <label for="search" class="sr-only">Cari Informasi</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-muted">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cari berdasarkan judul atau isi konten..." class="block w-full pl-9 pr-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                </div>
            </div>

            <div class="sm:col-span-3 lg:col-span-3">
                <select name="kategori" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Kategori --</option>
                    @foreach ($kategoriList as $key => $label)
                        <option value="{{ $key }}" {{ request('kategori') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3 lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-primary hover:bg-primary-dark text-white font-medium text-xs rounded-lg transition shadow-sm text-center">
                    Filter
                </button>
                @if (request()->hasAny(['search', 'kategori']))
                    <a href="{{ route('profil-wisata.index') }}" class="py-2 px-3 bg-canvas hover:bg-canvas text-primary-dark font-medium text-xs rounded-lg transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Konten Profil Wisata -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
                <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-3 w-12 text-center">Urutan</th>
                        <th scope="col" class="px-4 py-3 w-20">Gambar</th>
                        <th scope="col" class="px-4 py-3">Judul & Ringkasan Isi</th>
                        <th scope="col" class="px-4 py-3 w-36">Kategori</th>
                        <th scope="col" class="px-4 py-3 w-36 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-muted/20 text-primary-dark">
                    @forelse ($profils as $profil)
                        @php
                            $badgeClass = match ($profil->kategori) {
                                'profil' => 'bg-canvas text-primary',
                                'fasilitas' => 'bg-canvas text-primary',
                                'wahana' => 'bg-canvas text-primary',
                                default => 'bg-canvas text-primary-dark',
                            };
                        @endphp
                        <tr class="hover:bg-canvas transition">
                            <td class="px-4 py-4 text-center font-bold text-muted">
                                {{ $profil->urutan }}
                            </td>
                            <td class="px-4 py-4">
                                @if ($profil->gambar)
                                    <img src="{{ asset('storage/' . $profil->gambar) }}" alt="{{ $profil->judul }}" class="w-16 h-12 object-cover rounded-lg border border-muted/30 shadow-sm">
                                @else
                                    <div class="w-16 h-12 rounded-lg bg-canvas border border-muted/30 flex items-center justify-center text-primary">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-primary-dark text-sm">{{ $profil->judul }}</p>
                                <p class="text-muted mt-1 line-clamp-2 max-w-xl">{{ \Illuminate\Support\Str::limit($profil->isi, 140) }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ $kategoriList[$profil->kategori] ?? ucfirst($profil->kategori) }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-right">
                                @if (Auth::user()->isAdmin())
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('profil-wisata.edit', $profil) }}" class="px-2.5 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('profil-wisata.destroy', $profil) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus informasi &quot;{{ addslashes($profil->judul) }}&quot;?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-md bg-red-50 text-red-700 hover:bg-red-100 font-medium transition text-xs">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-muted italic">Hanya Lihat</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-muted">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-8 h-8 text-muted mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                    </svg>
                                    <p class="font-medium text-primary-dark">Belum ada data informasi wisata</p>
                                    <p class="text-xs text-muted mt-1">Coba ubah filter pencarian atau tambahkan konten baru.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($profils->hasPages())
            <div class="p-4 border-t border-muted/20 bg-canvas">
                {{ $profils->links() }}
            </div>
        @endif
    </div>
</x-dashboard-layout>