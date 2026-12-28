<x-dashboard-layout>
    <x-slot:header>
        Laporan &amp; Rekapitulasi Operasional
    </x-slot>

    @php
        $queryAktif = array_filter($filters, fn ($v) => $v !== null && $v !== '');
    @endphp

    <!-- Header & Tombol Cetak / Ekspor (Khusus Admin & Kasir) -->
    <div class="mb-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">{{ $jenisList[$filters['jenis']] ?? 'Laporan Operasional' }}</h2>
            <p class="text-xs text-muted mt-1">Rekapitulasi operasional Taman Wisata Tirta Alam sesuai jenis laporan dan rentang tanggal yang dipilih.</p>
        </div>

        @if (Auth::user()->isAdmin() || Auth::user()->isKasir())
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('laporan.cetak', $queryAktif) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-canvas text-primary-dark border border-muted/40 font-semibold text-xs rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    Cetak
                </a>

                <a href="{{ route('laporan.pdf', $queryAktif) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-red-600 hover:bg-red-700 text-white font-semibold text-xs rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Ekspor PDF
                </a>

                <a href="{{ route('laporan.excel', $queryAktif) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Ekspor Excel
                </a>
            </div>
        @else
            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                Mode Pantau Owner (Tanpa Cetak / Ekspor)
            </span>
        @endif
    </div>

    <!-- Tab Pilihan Jenis Laporan -->
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach ($jenisList as $key => $label)
            <a href="{{ route('laporan.index', array_merge(request()->only(['tanggal_mulai', 'tanggal_selesai', 'tiket_id']), ['jenis' => $key])) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold border transition {{ $filters['jenis'] === $key ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white text-primary-dark border-muted/30 hover:border-primary hover:text-primary-dark' }}">
                {{ str_replace('Laporan ', '', $label) }}
            </a>
        @endforeach
    </div>

    <!-- Form Filter Laporan -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-muted/30 shadow-sm">
        <form method="GET" action="{{ route('laporan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="jenis" value="{{ $filters['jenis'] }}">

            <div class="lg:col-span-3">
                <label for="tanggal_mulai" class="block text-[11px] font-semibold text-muted mb-1">Dari Tanggal</label>
                <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ $filters['tanggal_mulai'] }}" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-3">
                <label for="tanggal_selesai" class="block text-[11px] font-semibold text-muted mb-1">Sampai Tanggal</label>
                <input type="date" name="tanggal_selesai" id="tanggal_selesai" value="{{ $filters['tanggal_selesai'] }}" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
            </div>

            <div class="lg:col-span-3">
                <label for="tiket_id" class="block text-[11px] font-semibold text-muted mb-1">Jenis Tiket</label>
                <select name="tiket_id" id="tiket_id" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Jenis Tiket --</option>
                    @foreach ($tiketList as $tiket)
                        <option value="{{ $tiket->id }}" {{ (int) $filters['tiket_id'] === $tiket->id ? 'selected' : '' }}>{{ $tiket->nama_tiket }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="status" class="block text-[11px] font-semibold text-muted mb-1">Status</label>
                <select name="status" id="status" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Status --</option>
                    @foreach ($statusList as $key => $label)
                        <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-1">
                <button type="submit" class="w-full py-2 px-3 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg transition shadow-sm">
                    Terapkan
                </button>
            </div>
        </form>

        @if ($filters['tanggal_mulai'] || $filters['tanggal_selesai'] || $filters['tiket_id'] || $filters['status'])
            <div class="mt-3 pt-2.5 border-t border-muted/20 flex justify-end">
                <a href="{{ route('laporan.index', ['jenis' => $filters['jenis']]) }}" class="text-xs font-medium text-primary hover:underline">
                    Reset Filter
                </a>
            </div>
        @endif
    </div>

    <!-- 3 Kartu Ringkasan di Atas Tabel -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl p-5 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Total Pendapatan Terverifikasi</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">
                Rp{{ number_format((float) $ringkasan['total_pendapatan_terverifikasi'], 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-muted mt-1">
                Tiket: Rp{{ number_format((float) $ringkasan['pendapatan_tiket'], 0, ',', '.') }} &bull; Sewa: Rp{{ number_format((float) $ringkasan['pendapatan_sewa'], 0, ',', '.') }}
            </p>
        </div>

        <div class="bg-white rounded-xl p-5 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Total Tiket Terjual</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">
                {{ number_format($ringkasan['total_tiket_terjual']) }} <span class="text-xs font-normal text-muted">Tiket / Orang</span>
            </p>
            <p class="text-[11px] text-muted mt-1">Status terverifikasi &amp; selesai</p>
        </div>

        <div class="bg-white rounded-xl p-5 border border-muted/30 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Jumlah Penyewaan</p>
            <p class="text-2xl font-extrabold text-primary-dark mt-1">
                {{ number_format($ringkasan['jumlah_penyewaan']) }} <span class="text-xs font-normal text-muted">Transaksi</span>
            </p>
            <p class="text-[11px] text-muted mt-1">Aula &amp; penginapan terkonfirmasi / selesai</p>
        </div>
    </div>

    <!-- Tabel Data Laporan -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-muted/20 bg-canvas flex items-center justify-between text-xs">
            <span class="font-bold text-primary-dark">{{ $jenisList[$filters['jenis']] ?? 'Laporan' }}</span>
            <span class="text-muted">Total baris: <strong>{{ $data->count() }}</strong></span>
        </div>

        <div class="overflow-x-auto">
            @include('laporan.partials.tabel')
        </div>
    </div>
</x-dashboard-layout>
