<x-dashboard-layout>
    <x-slot:header>
        Kelola Data Aula &amp; Penginapan
    </x-slot>

    <!-- Header & Tombol Aksi -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">Daftar Aula &amp; Penginapan</h2>
            <p class="text-xs text-muted mt-1">Kelola data fasilitas sewa harian (aula pertemuan dan kamar penginapan), harga, serta status ketersediaannya.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('sewa.index') }}" target="_blank" class="inline-flex items-center px-3.5 py-2.5 bg-white hover:bg-canvas text-primary-dark border border-muted/40 font-medium text-xs rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                </svg>
                Lihat Halaman Publik
            </a>

            @if (Auth::user()->isAdmin())
                <a href="{{ route('fasilitas-sewa.create') }}" class="inline-flex items-center px-4 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Tambah Aula / Penginapan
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
        <form method="GET" action="{{ route('fasilitas-sewa.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-5">
                <label for="search" class="sr-only">Cari Aula atau Penginapan</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-muted">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cari nama aula, penginapan, atau fasilitas..." class="block w-full pl-9 pr-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                </div>
            </div>

            <div class="sm:col-span-2">
                <select name="jenis" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Jenis --</option>
                    <option value="aula" {{ request('jenis') === 'aula' ? 'selected' : '' }}>Aula</option>
                    <option value="penginapan" {{ request('jenis') === 'penginapan' ? 'selected' : '' }}>Penginapan</option>
                </select>
            </div>

            <div class="sm:col-span-3">
                <select name="status" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Status --</option>
                    <option value="tersedia" {{ request('status') === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                    <option value="tidak_tersedia" {{ request('status') === 'tidak_tersedia' ? 'selected' : '' }}>Tidak Tersedia</option>
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-primary hover:bg-primary-dark text-white font-medium text-xs rounded-lg transition shadow-sm text-center">
                    Filter
                </button>
                @if (request()->hasAny(['search', 'jenis', 'status']))
                    <a href="{{ route('fasilitas-sewa.index') }}" class="py-2 px-3 bg-canvas hover:bg-canvas text-primary-dark font-medium text-xs rounded-lg transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Data Fasilitas Sewa -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
                <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
                    <tr>
                        <th scope="col" class="px-5 py-3 w-12 text-center">No</th>
                        <th scope="col" class="px-5 py-3 w-28">Jenis</th>
                        <th scope="col" class="px-5 py-3">Nama &amp; Ringkasan Fasilitas</th>
                        <th scope="col" class="px-5 py-3 w-36">Harga / Hari</th>
                        <th scope="col" class="px-5 py-3 w-36 text-center">Status</th>
                        <th scope="col" class="px-5 py-3 w-48 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-muted/20 text-primary-dark">
                    @forelse ($fasilitasList as $index => $item)
                        <tr class="hover:bg-canvas transition">
                            <td class="px-5 py-4 text-center text-muted font-medium">
                                {{ $fasilitasList->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-4">
                                @if ($item->jenis === 'aula')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary">
                                        Aula
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary">
                                        Penginapan
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-primary-dark text-sm">{{ $item->nama }}</p>
                                <p class="text-muted mt-0.5 max-w-lg">{{ \Illuminate\Support\Str::limit($item->fasilitas, 120) }}</p>
                            </td>
                            <td class="px-5 py-4 font-bold text-primary-dark whitespace-nowrap">
                                Rp{{ number_format((float) $item->harga, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if ($item->status_ketersediaan === 'tersedia')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                        Tersedia
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Tidak Tersedia
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Semua role dashboard (Admin, Owner, Kasir) boleh melihat detail -->
                                    <a href="{{ route('fasilitas-sewa.show', $item) }}" class="px-2.5 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                        Detail
                                    </a>

                                    @if (Auth::user()->isAdmin())
                                        <a href="{{ route('fasilitas-sewa.edit', $item) }}" class="px-2.5 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('fasilitas-sewa.destroy', $item) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data &quot;{{ addslashes($item->nama) }}&quot;?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-md bg-red-50 text-red-700 hover:bg-red-100 font-medium transition text-xs">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-muted">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-8 h-8 text-muted mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"></path>
                                    </svg>
                                    <p class="font-medium text-primary-dark">Belum ada data aula atau penginapan</p>
                                    <p class="text-xs text-muted mt-1">Coba ubah filter pencarian atau tambahkan data baru.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($fasilitasList->hasPages())
            <div class="p-4 border-t border-muted/20 bg-canvas">
                {{ $fasilitasList->links() }}
            </div>
        @endif
    </div>
</x-dashboard-layout>