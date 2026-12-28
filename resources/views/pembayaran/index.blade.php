<x-dashboard-layout>
    <x-slot:header>
        Kelola &amp; Verifikasi Pembayaran
    </x-slot>

    <!-- Header & Tombol Aksi -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">Daftar Pembayaran Masuk</h2>
            <p class="text-xs text-muted mt-1">Periksa bukti transfer/QRIS pengunjung, lakukan verifikasi atau penolakan, serta catat pembayaran tunai loket.</p>
        </div>

        @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
            <a href="{{ route('pembayaran.tunai.create') }}" class="inline-flex items-center px-4 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Catat Pembayaran Tunai
            </a>
        @else
            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                Mode Lihat Saja (Read-Only)
            </span>
        @endif
    </div>

    <!-- Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Menunggu Verifikasi</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">{{ number_format($ringkasan['menunggu']) }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Diverifikasi</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">Rp{{ number_format($ringkasan['diverifikasi_total'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Pembayaran Ditolak</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">{{ number_format($ringkasan['ditolak']) }}</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-muted/30 shadow-sm">
        <form method="GET" action="{{ route('pembayaran.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-3">
                <label for="search" class="block text-[11px] font-semibold text-muted mb-1">Cari Kode / Nama</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="TA-... / SWA-... / nama" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-2">
                <label for="status" class="block text-[11px] font-semibold text-muted mb-1">Status</label>
                <select name="status" id="status" class="block w-full py-2 px-2.5 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua --</option>
                    @foreach ($statusList as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="metode" class="block text-[11px] font-semibold text-muted mb-1">Metode</label>
                <select name="metode" id="metode" class="block w-full py-2 px-2.5 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua --</option>
                    @foreach ($metodeList as $key => $label)
                        <option value="{{ $key }}" {{ request('metode') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="jenis" class="block text-[11px] font-semibold text-muted mb-1">Transaksi</label>
                <select name="jenis" id="jenis" class="block w-full py-2 px-2.5 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua --</option>
                    <option value="tiket" {{ request('jenis') === 'tiket' ? 'selected' : '' }}>Pembelian Tiket</option>
                    <option value="sewa" {{ request('jenis') === 'sewa' ? 'selected' : '' }}>Penyewaan</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="tanggal_mulai" class="block text-[11px] font-semibold text-muted mb-1">Dari Tgl. Bayar</label>
                <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="block w-full px-2.5 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-1">
                <button type="submit" class="w-full py-2 px-3 bg-primary hover:bg-primary-dark text-white font-medium text-xs rounded-lg transition shadow-sm">
                    Filter
                </button>
            </div>
        </form>

        @if (request()->hasAny(['search', 'status', 'metode', 'jenis', 'tanggal_mulai', 'tanggal_selesai']))
            <div class="mt-3 pt-2.5 border-t border-muted/20 flex justify-end">
                <a href="{{ route('pembayaran.index') }}" class="text-xs font-medium text-primary hover:underline">Reset Filter</a>
            </div>
        @endif
    </div>

    <!-- Tabel Pembayaran -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
                <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-3">Waktu Bayar</th>
                        <th scope="col" class="px-4 py-3">Transaksi &amp; Pelanggan</th>
                        <th scope="col" class="px-4 py-3">Metode</th>
                        <th scope="col" class="px-4 py-3">Jumlah</th>
                        <th scope="col" class="px-4 py-3 text-center">Bukti</th>
                        <th scope="col" class="px-4 py-3 text-center">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-muted/20 text-primary-dark">
                    @forelse ($pembayarans as $item)
                        @php
                            $badgeClass = match ($item->status) {
                                'menunggu' => 'bg-amber-100 text-amber-800',
                                'diverifikasi' => 'bg-canvas text-primary',
                                'ditolak' => 'bg-red-100 text-red-700',
                                default => 'bg-canvas text-primary-dark',
                            };
                        @endphp
                        <tr class="hover:bg-canvas transition">
                            <td class="px-4 py-3.5 whitespace-nowrap text-muted">
                                {{ $item->tanggal_bayar ? $item->tanggal_bayar->format('d M Y H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="font-mono font-bold text-primary">{{ $item->kode_transaksi }}</span>
                                <span class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] font-semibold {{ in_array($item->payable_type, ['tiket', \App\Models\PembelianTiket::class], true) ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                    {{ $item->jenis_transaksi }}
                                </span>
                                <p class="text-[11px] text-muted mt-0.5">{{ $item->nama_pelanggan }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-medium text-primary-dark">
                                {{ $item->metode_label }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-primary-dark whitespace-nowrap">
                                Rp{{ number_format((float) $item->jumlah, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if ($item->bukti_pembayaran)
                                    <a href="{{ route('pembayaran.bukti', $item) }}" target="_blank" class="inline-flex items-center px-2 py-1 rounded bg-canvas text-primary hover:bg-canvas text-[11px] font-semibold">
                                        {{ $item->is_pdf ? 'Lihat PDF' : 'Lihat Foto' }}
                                    </a>
                                @else
                                    <span class="text-[11px] text-muted italic">Tunai</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ $item->status_label }}
                                </span>
                                @if ($item->petugasVerifikasi)
                                    <span class="block text-[10px] text-muted mt-0.5">oleh {{ $item->petugasVerifikasi->nama }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('pembayaran.show', $item) }}" class="px-2.5 py-1.5 rounded-md {{ (Auth::user()->isAdmin() || Auth::user()->isKasir()) && $item->status === 'menunggu' ? 'bg-primary text-white hover:bg-primary-dark font-semibold' : 'bg-canvas text-primary hover:bg-canvas font-medium' }} transition text-xs">
                                        {{ (Auth::user()->isAdmin() || Auth::user()->isKasir()) && $item->status === 'menunggu' ? 'Periksa & Verifikasi' : 'Detail' }}
                                    </a>

                                    @if (Auth::user()->isAdmin() && $item->status !== 'diverifikasi')
                                        <form method="POST" action="{{ route('pembayaran.destroy', $item) }}" onsubmit="return confirm('Yakin ingin menghapus data pembayaran ini?');" class="inline">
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
                            <td colspan="7" class="px-5 py-10 text-center text-muted">
                                <p class="font-medium text-primary-dark">Belum ada data pembayaran masuk</p>
                                <p class="text-xs text-muted mt-1">Bukti transfer pengunjung dan catatan pembayaran tunai loket akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pembayarans->hasPages())
            <div class="p-4 border-t border-muted/20 bg-canvas">
                {{ $pembayarans->links() }}
            </div>
        @endif
    </div>
</x-dashboard-layout>
