<x-dashboard-layout>
    <x-slot:header>
        Kelola Penyewaan Aula &amp; Penginapan
    </x-slot>

    <!-- Header & Tombol Aksi -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">Daftar Penyewaan Masuk</h2>
            <p class="text-xs text-muted mt-1">Kelola jadwal penyewaan aula pertemuan dan penginapan dari pemesanan online maupun loket langsung.</p>
        </div>

        @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
            <a href="{{ route('penyewaan.loket.create') }}" class="inline-flex items-center px-4 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Input Penyewaan Loket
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
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Penyewaan</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">{{ number_format($ringkasan['total_transaksi']) }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Jadwal Aktif (Menunggu/Terkonfirmasi)</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">{{ number_format($ringkasan['penyewaan_aktif']) }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Nilai Terkonfirmasi</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">Rp{{ number_format($ringkasan['total_pendapatan'], 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-muted/30 shadow-sm">
        <form method="GET" action="{{ route('penyewaan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-3">
                <label for="search" class="block text-[11px] font-semibold text-muted mb-1">Cari Kode / Penyewa / Telp</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="SWA-... atau nama penyewa" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-2">
                <label for="fasilitas_sewa_id" class="block text-[11px] font-semibold text-muted mb-1">Fasilitas</label>
                <select name="fasilitas_sewa_id" id="fasilitas_sewa_id" class="block w-full py-2 px-2.5 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua --</option>
                    @foreach ($fasilitasList as $f)
                        <option value="{{ $f->id }}" {{ (string) request('fasilitas_sewa_id') === (string) $f->id ? 'selected' : '' }}>{{ $f->nama }}</option>
                    @endforeach
                </select>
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
                <label for="tanggal_mulai" class="block text-[11px] font-semibold text-muted mb-1">Dari Tanggal</label>
                <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="block w-full px-2.5 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-2">
                <label for="tanggal_selesai" class="block text-[11px] font-semibold text-muted mb-1">Sampai Tanggal</label>
                <input type="date" name="tanggal_selesai" id="tanggal_selesai" value="{{ request('tanggal_selesai') }}" class="block w-full px-2.5 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-1">
                <button type="submit" class="w-full py-2 px-3 bg-primary hover:bg-primary-dark text-white font-medium text-xs rounded-lg transition shadow-sm">
                    Filter
                </button>
            </div>
        </form>

        @if (request()->hasAny(['search', 'fasilitas_sewa_id', 'status', 'sumber', 'tanggal_mulai', 'tanggal_selesai']))
            <div class="mt-3 pt-2.5 border-t border-muted/20 flex justify-end">
                <a href="{{ route('penyewaan.index') }}" class="text-xs font-medium text-primary hover:underline">Reset Filter</a>
            </div>
        @endif
    </div>

    <!-- Tabel Penyewaan -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
                <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kode Sewa</th>
                        <th scope="col" class="px-4 py-3">Penyewa &amp; Telp</th>
                        <th scope="col" class="px-4 py-3">Aula / Penginapan</th>
                        <th scope="col" class="px-4 py-3">Jadwal Sewa</th>
                        <th scope="col" class="px-4 py-3">Total</th>
                        <th scope="col" class="px-4 py-3 text-center">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-muted/20 text-primary-dark">
                    @forelse ($penyewaans as $item)
                        @php
                            $badgeClass = match ($item->status) {
                                'menunggu' => 'bg-amber-100 text-amber-800',
                                'terkonfirmasi' => 'bg-canvas text-primary',
                                'selesai' => 'bg-canvas text-primary',
                                'dibatalkan' => 'bg-red-100 text-red-700',
                                default => 'bg-canvas text-primary-dark',
                            };
                        @endphp
                        <tr class="hover:bg-canvas transition">
                            <td class="px-4 py-3.5 font-mono font-bold text-primary whitespace-nowrap">
                                {{ $item->kode_sewa }}
                                <span class="block font-sans text-[10px] font-semibold mt-0.5 {{ $item->sumber === 'loket' ? 'text-purple-700' : 'text-primary' }}">
                                    {{ $item->sumber === 'loket' ? 'Loket (Walk-in)' : 'Online' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-primary-dark">{{ $item->nama_penyewa }}</p>
                                <p class="text-[11px] text-muted">{{ $item->no_telepon }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-primary-dark">{{ $item->fasilitasSewa?->nama ?? '-' }}</p>
                                @if ($item->fasilitasSewa)
                                    <span class="text-[10px] uppercase font-bold {{ $item->fasilitasSewa->jenis === 'aula' ? 'text-primary' : 'text-primary' }}">
                                        {{ $item->fasilitasSewa->jenis }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="font-medium text-primary-dark">{{ $item->tanggal_mulai->format('d M Y') }} &ndash; {{ $item->tanggal_selesai->format('d M Y') }}</span>
                                <span class="block text-[11px] text-muted">{{ $item->jumlah_hari }} hari</span>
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
                                    @if ((Auth::user()->isAdmin() || Auth::user()->isKasir()) && $item->status === 'menunggu')
                                        <form method="POST" action="{{ route('penyewaan.update-status', $item) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="terkonfirmasi">
                                            <button type="submit" class="px-2 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-semibold transition text-xs">
                                                Konfirmasi
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('penyewaan.show', $item) }}" class="px-2 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                        Detail
                                    </a>

                                    @if (Auth::user()->isAdmin())
                                        <form method="POST" action="{{ route('penyewaan.destroy', $item) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus penyewaan {{ $item->kode_sewa }}?');" class="inline">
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
                                <p class="font-medium text-primary-dark">Belum ada data penyewaan</p>
                                <p class="text-xs text-muted mt-1">Pengajuan sewa online dan transaksi loket akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($penyewaans->hasPages())
            <div class="p-4 border-t border-muted/20 bg-canvas">
                {{ $penyewaans->links() }}
            </div>
        @endif
    </div>
</x-dashboard-layout>
