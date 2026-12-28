<x-dashboard-layout>
    <x-slot:header>
        Kelola Master Tiket Masuk
    </x-slot>

    <!-- Header & Tombol Aksi -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">Daftar Jenis Tiket Masuk</h2>
            <p class="text-xs text-muted mt-1">Kelola kategori tiket, tarif masuk pengunjung, keterangan, dan status ketersediaan tiket.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('tiket.info') }}" target="_blank" class="inline-flex items-center px-3.5 py-2.5 bg-white hover:bg-canvas text-primary-dark border border-muted/40 font-medium text-xs rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                </svg>
                Lihat Halaman Tiket Publik
            </a>

            @if (Auth::user()->isAdmin())
                <a href="{{ route('tikets.create') }}" class="inline-flex items-center px-4 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Tambah Jenis Tiket
                </a>
            @else
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                    Mode Lihat Saja (Read-Only)
                </span>
            @endif
        </div>
    </div>

    <!-- Catatan Aturan Bisnis -->
    @if (Auth::user()->isAdmin())
        <div class="mb-6 p-3.5 rounded-xl bg-canvas border border-muted/30 text-primary-dark text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 text-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <p>
                <strong>Catatan:</strong> Jenis tiket yang sudah pernah dibeli oleh pengunjung tidak dapat dihapus untuk menjaga keutuhan riwayat transaksi. Gunakan tombol <strong>Nonaktifkan</strong> jika tiket tidak lagi dijual.
            </p>
        </div>
    @endif

    <!-- Filter & Pencarian -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-muted/30 shadow-sm">
        <form method="GET" action="{{ route('tikets.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6 lg:col-span-7">
                <label for="search" class="sr-only">Cari Tiket</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-muted">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cari berdasarkan nama tiket atau keterangan..." class="block w-full pl-9 pr-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                </div>
            </div>

            <div class="sm:col-span-3 lg:col-span-3">
                <select name="status" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Status --</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif (Dijual)</option>
                    <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif (Disembunyikan)</option>
                </select>
            </div>

            <div class="sm:col-span-3 lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-primary hover:bg-primary-dark text-white font-medium text-xs rounded-lg transition shadow-sm text-center">
                    Filter
                </button>
                @if (request()->hasAny(['search', 'status']))
                    <a href="{{ route('tikets.index') }}" class="py-2 px-3 bg-canvas hover:bg-canvas text-primary-dark font-medium text-xs rounded-lg transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Master Tiket -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
                <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
                    <tr>
                        <th scope="col" class="px-5 py-3 w-12 text-center">No</th>
                        <th scope="col" class="px-5 py-3">Nama Tiket & Keterangan</th>
                        <th scope="col" class="px-5 py-3 w-36">Harga</th>
                        <th scope="col" class="px-5 py-3 w-32 text-center">Status</th>
                        <th scope="col" class="px-5 py-3 w-32 text-center">Transaksi</th>
                        <th scope="col" class="px-5 py-3 w-56 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-muted/20 text-primary-dark">
                    @forelse ($tikets as $index => $tiket)
                        <tr class="hover:bg-canvas transition">
                            <td class="px-5 py-4 text-center text-muted font-medium">
                                {{ $tikets->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-4 align-top">
                                <p class="font-semibold text-primary-dark text-sm">{{ $tiket->nama_tiket }}</p>
                                <p class="text-muted mt-1 max-w-md leading-relaxed break-words">{{ $tiket->keterangan ?: 'Tidak ada keterangan tambahan.' }}</p>
                            </td>
                            <td class="px-5 py-4 font-bold text-primary-dark whitespace-nowrap">
                                @if ((float) $tiket->harga <= 0)
                                    <span class="text-primary">Gratis (Rp0)</span>
                                @else
                                    Rp{{ number_format((float) $tiket->harga, 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if ($tiket->aktif)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary-dark">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary-dark"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if ($tiket->pembelian_tikets_count > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-canvas text-primary border border-muted/30">
                                        {{ $tiket->pembelian_tikets_count }} transaksi
                                    </span>
                                @else
                                    <span class="text-muted">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @if (Auth::user()->isAdmin())
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Toggle Aktif / Nonaktif -->
                                        <form method="POST" action="{{ route('tikets.toggle-aktif', $tiket) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            @if ($tiket->aktif)
                                                <button type="submit" class="px-2.5 py-1.5 rounded-md bg-amber-50 text-amber-700 hover:bg-amber-100 font-medium transition text-xs" title="Nonaktifkan tiket ini">
                                                    Nonaktifkan
                                                </button>
                                            @else
                                                <button type="submit" class="px-2.5 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs" title="Aktifkan kembali tiket ini">
                                                    Aktifkan
                                                </button>
                                            @endif
                                        </form>

                                        <!-- Tombol Ubah -->
                                        <a href="{{ route('tikets.edit', $tiket) }}" class="px-2.5 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                            Ubah
                                        </a>

                                        <!-- Tombol Hapus -->
                                        <form method="POST" action="{{ route('tikets.destroy', $tiket) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tiket &quot;{{ addslashes($tiket->nama_tiket) }}&quot;?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-md {{ $tiket->pembelian_tikets_count > 0 ? 'bg-canvas text-muted hover:bg-red-50 hover:text-red-700' : 'bg-red-50 text-red-700 hover:bg-red-100' }} font-medium transition text-xs" title="{{ $tiket->pembelian_tikets_count > 0 ? 'Tiket pernah dibeli, penghapusan akan ditolak sistem' : 'Hapus tiket' }}">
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
                            <td colspan="6" class="px-5 py-10 text-center text-muted">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-8 h-8 text-muted mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                                    </svg>
                                    <p class="font-medium text-primary-dark">Belum ada jenis tiket</p>
                                    <p class="text-xs text-muted mt-1">Silakan tambahkan jenis tiket atau ubah filter pencarian Anda.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tikets->hasPages())
            <div class="p-4 border-t border-muted/20 bg-canvas">
                {{ $tikets->links() }}
            </div>
        @endif
    </div>
</x-dashboard-layout>