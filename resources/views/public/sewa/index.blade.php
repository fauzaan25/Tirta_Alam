<x-public-layout>
    <x-slot:title>
        Daftar Aula &amp; Penginapan - Taman Wisata Tirta Alam
    </x-slot>

    <!-- Header Halaman -->
    <section class="bg-primary text-white py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-canvas border border-white/20 mb-3">
                        Layanan Penyewaan Fasilitas
                    </span>
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Daftar Aula &amp; Penginapan</h1>
                    <p class="text-sm sm:text-base text-canvas mt-2 max-w-2xl">
                        Pilihan aula pertemuan untuk acara rombongan dan penginapan bernuansa alam pegunungan di Taman Wisata Tirta Alam, Sagalaherang, Subang.
                    </p>
                </div>

                <!-- Ringkasan Jumlah Unit -->
                <div class="flex items-center gap-3 shrink-0">
                    <div class="px-4 py-3 rounded-xl bg-white/10 border border-white/20 backdrop-blur-sm text-center min-w-[100px]">
                        <p class="text-xl font-extrabold text-canvas">{{ $totalAula }}</p>
                        <p class="text-[11px] text-canvas">Unit Aula</p>
                    </div>
                    <div class="px-4 py-3 rounded-xl bg-white/10 border border-white/20 backdrop-blur-sm text-center min-w-[100px]">
                        <p class="text-xl font-extrabold text-canvas">{{ $totalPenginapan }}</p>
                        <p class="text-[11px] text-canvas">Penginapan</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Form Filter Jenis & Harga -->
        <section class="bg-white rounded-2xl border border-muted/30 shadow-sm p-5 sm:p-6 mb-8">
            <form method="GET" action="{{ route('sewa.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                <!-- Kata Kunci -->
                <div class="lg:col-span-3">
                    <label for="search" class="block text-xs font-semibold text-primary-dark mb-1.5">Cari Nama / Fasilitas</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Contoh: AC, Aula, Villa..." class="block w-full px-3.5 py-2 border border-muted/40 rounded-lg text-sm text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                </div>

                <!-- Filter Jenis -->
                <div class="lg:col-span-2">
                    <label for="jenis" class="block text-xs font-semibold text-primary-dark mb-1.5">Jenis</label>
                    <select name="jenis" id="jenis" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-sm text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                        <option value="">Semua Jenis</option>
                        <option value="aula" {{ request('jenis') === 'aula' ? 'selected' : '' }}>Aula</option>
                        <option value="penginapan" {{ request('jenis') === 'penginapan' ? 'selected' : '' }}>Penginapan</option>
                    </select>
                </div>

                <!-- Harga Minimum -->
                <div class="lg:col-span-2">
                    <label for="harga_min" class="block text-xs font-semibold text-primary-dark mb-1.5">Harga Min. (Rp)</label>
                    <input type="number" name="harga_min" id="harga_min" value="{{ request('harga_min') }}" min="0" step="50000" placeholder="0" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-sm text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                </div>

                <!-- Harga Maksimum -->
                <div class="lg:col-span-2">
                    <label for="harga_max" class="block text-xs font-semibold text-primary-dark mb-1.5">Harga Maks. (Rp)</label>
                    <input type="number" name="harga_max" id="harga_max" value="{{ request('harga_max') }}" min="0" step="50000" placeholder="2000000" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-sm text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                </div>

                <!-- Urutkan Harga -->
                <div class="lg:col-span-2">
                    <label for="urutkan" class="block text-xs font-semibold text-primary-dark mb-1.5">Urutkan</label>
                    <select name="urutkan" id="urutkan" class="block w-full px-3 py-2 border border-muted/40 rounded-lg text-sm text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                        <option value="">Default</option>
                        <option value="harga_asc" {{ request('urutkan') === 'harga_asc' ? 'selected' : '' }}>Harga Termurah</option>
                        <option value="harga_desc" {{ request('urutkan') === 'harga_desc' ? 'selected' : '' }}>Harga Termahal</option>
                    </select>
                </div>

                <!-- Tombol Filter -->
                <div class="sm:col-span-2 lg:col-span-1 flex items-center gap-2">
                    <button type="submit" class="w-full py-2.5 px-3 bg-primary hover:bg-primary-dark text-white text-xs font-bold rounded-lg shadow-sm transition">
                        Filter
                    </button>
                </div>
            </form>

            @if (request()->hasAny(['search', 'jenis', 'harga_min', 'harga_max', 'urutkan']))
                <div class="mt-4 pt-3 border-t border-muted/20 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-muted">
                        Menampilkan <strong>{{ $fasilitasSewa->total() }}</strong> hasil sesuai filter.
                    </span>
                    <a href="{{ route('sewa.index') }}" class="text-primary hover:text-primary-dark font-semibold hover:underline">
                        Reset Semua Filter
                    </a>
                </div>
            @endif
        </section>

        <!-- Daftar Kartu Aula & Penginapan -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($fasilitasSewa as $item)
                <article class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:shadow-md hover:border-primary transition overflow-hidden flex flex-col justify-between">
                    <div>
                        <!-- Header Visual Kartu -->
                        <div class="h-2.5 {{ $item->jenis === 'aula' ? 'bg-primary' : 'bg-primary' }}"></div>

                        <div class="p-6">
                            <!-- Badge Jenis & Ketersediaan -->
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $item->jenis === 'aula' ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                    {{ $item->jenis === 'aula' ? 'Aula' : 'Penginapan' }}
                                </span>

                                @if ($item->status_ketersediaan === 'tersedia')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary border border-muted/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                        Tersedia
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Tidak Tersedia
                                    </span>
                                @endif
                            </div>

                            <!-- Nama & Tarif -->
                            <h2 class="text-lg font-extrabold text-primary-dark">
                                <a href="{{ route('sewa.show', $item) }}" class="hover:text-primary-dark transition">
                                    {{ $item->nama }}
                                </a>
                            </h2>

                            <div class="mt-3 mb-4 pb-4 border-b border-muted/20">
                                <p class="text-2xl font-extrabold text-primary">
                                    Rp{{ number_format((float) $item->harga, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-muted">/ hari</span>
                                </p>
                            </div>

                            <!-- Ringkasan Fasilitas -->
                            <p class="text-xs text-muted leading-relaxed">
                                {{ \Illuminate\Support\Str::limit($item->fasilitas, 150) }}
                            </p>
                        </div>
                    </div>

                    <!-- Tombol Detail & Sewa -->
                    <div class="px-6 py-4 bg-canvas border-t border-muted/20 flex items-center gap-2.5">
                        <a href="{{ route('sewa.show', $item) }}" class="flex-1 text-center px-3.5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary text-xs font-semibold transition">
                            Lihat Detail
                        </a>

                        @if ($item->status_ketersediaan === 'tersedia')
                            @if (Auth::check() && (Auth::user()->isAdmin() || Auth::user()->isKasir()))
                                <a href="{{ route('penyewaan.loket.create', ['fasilitas_sewa_id' => $item->id]) }}" class="flex-1 text-center px-3.5 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition">
                                    Input Sewa
                                </a>
                            @elseif (! Auth::check() || Auth::user()->isPengunjung())
                                <a href="{{ route('penyewaan.pengunjung.create', $item) }}" class="flex-1 text-center px-3.5 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition">
                                    Sewa
                                </a>
                            @endif
                        @else
                            <button type="button" disabled class="flex-1 text-center px-3.5 py-2.5 rounded-xl bg-canvas text-muted text-xs font-semibold cursor-not-allowed">
                                Tidak Tersedia
                            </button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-muted/30 p-12 text-center">
                    <svg class="w-10 h-10 text-muted mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"></path>
                    </svg>
                    <p class="text-base font-bold text-primary-dark">Tidak ada aula atau penginapan yang sesuai</p>
                    <p class="text-xs text-muted mt-1">Coba sesuaikan filter jenis atau rentang harga yang Anda pilih.</p>
                    <a href="{{ route('sewa.index') }}" class="inline-block mt-4 px-4 py-2 rounded-lg bg-primary hover:bg-primary-dark text-white text-xs font-semibold transition">
                        Tampilkan Semua
                    </a>
                </div>
            @endforelse
        </section>

        @if ($fasilitasSewa->hasPages())
            <div class="mt-8">
                {{ $fasilitasSewa->links() }}
            </div>
        @endif
    </div>
</x-public-layout>