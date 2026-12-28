<x-dashboard-layout>
    <x-slot:header>
        Kelola Pembelian Tiket Masuk
    </x-slot>

    <!-- Header & Tombol Aksi -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">Daftar Pembelian Tiket Masuk</h2>
            <p class="text-xs text-muted mt-1">Pantau dan kelola seluruh transaksi tiket masuk (pemesanan online maupun transaksi langsung di loket).</p>
        </div>

        @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
            <a href="{{ route('pembelian-tiket.loket.create') }}" class="inline-flex items-center px-4 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Transaksi Loket (Walk-in)
            </a>
        @else
            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                Mode Lihat Saja (Read-Only)
            </span>
        @endif
    </div>

    <!-- Ringkasan Singkat sesuai Filter -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Transaksi</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">{{ number_format($ringkasan['total_transaksi']) }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Pengunjung (Aktif)</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">{{ number_format($ringkasan['total_pengunjung']) }} <span class="text-xs font-normal text-muted">Orang</span></p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Pendapatan Terverifikasi</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">Rp{{ number_format($ringkasan['total_pendapatan'], 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Filter Pencarian, Status, Sumber & Tanggal Kunjungan -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-muted/30 shadow-sm">
        <form method="GET" action="{{ route('pembelian-tiket.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-3">
                <label for="search" class="block text-[11px] font-semibold text-muted mb-1">Cari Kode / Pembeli</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="TA-2026... atau nama" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-2">
                <label for="status" class="block text-[11px] font-semibold text-muted mb-1">Status</label>
                <select name="status" id="status" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Status --</option>
                    @foreach ($statusList as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="sumber" class="block text-[11px] font-semibold text-muted mb-1">Sumber</label>
                <select name="sumber" id="sumber" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua --</option>
                    <option value="online" {{ request('sumber') === 'online' ? 'selected' : '' }}>Online</option>
                    <option value="loket" {{ request('sumber') === 'loket' ? 'selected' : '' }}>Loket</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="tanggal_mulai" class="block text-[11px] font-semibold text-muted mb-1">Dari Tanggal</label>
                <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="block w-full px-2.5 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-2">
                <label for="tanggal_selesai" class="block text-[11px] font-semibold text-muted mb-1">Sampai Tanggal</label>
                <input type="date" name="tanggal_selesai" id="tanggal_selesai" value="{{ request('tanggal_selesai') }}" class="block w-full px-2.5 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-1 flex items-center gap-1.5">
                <button type="submit" class="w-full py-2 px-3 bg-primary hover:bg-primary-dark text-white font-medium text-xs rounded-lg transition shadow-sm">
                    Filter
                </button>
            </div>
        </form>

        @if (request()->hasAny(['search', 'status', 'sumber', 'tanggal_mulai', 'tanggal_selesai']))
            <div class="mt-3 pt-2.5 border-t border-muted/20 flex justify-end">
                <a href="{{ route('pembelian-tiket.index') }}" class="text-xs font-medium text-primary hover:underline">
                    Reset Filter
                </a>
            </div>
        @endif
    </div>

    <!-- Tabel Daftar Pembelian Tiket -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
                <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kode Tiket</th>
                        <th scope="col" class="px-4 py-3">Pembeli &amp; Sumber</th>
                        <th scope="col" class="px-4 py-3">Jenis Tiket</th>
                        <th scope="col" class="px-4 py-3">Tgl. Kunjungan</th>
                        <th scope="col" class="px-4 py-3 text-center">Jml</th>
                        <th scope="col" class="px-4 py-3">Total</th>
                        <th scope="col" class="px-4 py-3 text-center">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-muted/20 text-primary-dark">
                    @forelse ($pembelians as $item)
                        @php
                            $badgeClass = match ($item->status) {
                                'menunggu' => 'bg-amber-100 text-amber-800',
                                'terverifikasi' => 'bg-canvas text-primary',
                                'selesai' => 'bg-canvas text-primary',
                                'dibatalkan' => 'bg-red-100 text-red-700',
                                default => 'bg-canvas text-primary-dark',
                            };
                        @endphp
                        <tr class="hover:bg-canvas transition">
                            <td class="px-4 py-3.5 font-mono font-bold text-primary whitespace-nowrap">
                                {{ $item->kode_tiket }}
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-primary-dark">{{ $item->nama_pembeli }}</p>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold mt-0.5 {{ $item->sumber === 'loket' ? 'bg-purple-100 text-purple-800' : 'bg-canvas text-primary' }}">
                                    {{ $item->sumber === 'loket' ? 'Loket (Walk-in)' : 'Online' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-primary-dark">
                                {{ $item->tiket?->nama_tiket ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-muted">
                                {{ $item->tanggal_kunjungan->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-primary-dark">
                                {{ $item->jumlah }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-primary-dark whitespace-nowrap">
                                Rp{{ number_format((float) $item->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ $item->status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Tombol Verifikasi Cepat (Kasir & Admin) untuk status menunggu -->
                                    @if ((Auth::user()->isAdmin() || Auth::user()->isKasir()) && $item->status === 'menunggu')
                                        <form method="POST" action="{{ route('pembelian-tiket.update-status', $item) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="terverifikasi">
                                            <button type="submit" class="px-2 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-semibold transition text-xs" title="Verifikasi tiket menjadi lunas">
                                                Verifikasi
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Detail (Admin, Kasir, Owner) -->
                                    <a href="{{ route('pembelian-tiket.show', $item) }}" class="px-2 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                        Detail
                                    </a>

                                    <!-- Cetak Struk (Khusus Admin & Kasir, Owner tidak boleh cetak) -->
                                    @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
                                        <a href="{{ route('pembelian-tiket.cetak', $item) }}" target="_blank" class="px-2 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                            Cetak
                                        </a>
                                    @endif

                                    <!-- Hapus (Khusus Admin) -->
                                    @if (Auth::user()->isAdmin())
                                        <form method="POST" action="{{ route('pembelian-tiket.destroy', $item) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus transaksi tiket {{ $item->kode_tiket }}?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1.5 rounded-md bg-red-50 text-red-700 hover:bg-red-100 font-medium transition text-xs">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-muted">
                                <p class="font-medium text-primary-dark">Belum ada data pembelian tiket</p>
                                <p class="text-xs text-muted mt-1">Transaksi online pengunjung dan input loket akan tampil di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pembelians->hasPages())
            <div class="p-4 border-t border-muted/20 bg-canvas">
                {{ $pembelians->links() }}
            </div>
        @endif
    </div>
</x-dashboard-layout>
