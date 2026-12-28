<x-public-layout>
    <x-slot:title>
        Profil &amp; Informasi Wisata - Taman Wisata Tirta Alam
    </x-slot>

    <!-- Header Halaman -->
    <section class="bg-primary text-white py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-canvas border border-white/20 mb-3">
                Informasi Resmi Wisata
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Profil &amp; Fasilitas Taman Wisata Tirta Alam</h1>
            <p class="text-sm sm:text-base text-canvas mt-2 max-w-2xl">
                Mengenal lebih dekat destinasi wisata mata air pegunungan alami di Sagalaherang, Subang beserta seluruh fasilitas, wahana, dan informasi kunjungan.
            </p>

            <!-- Tautan Cepat Kategori -->
            <div class="flex flex-wrap gap-2 mt-6">
                <a href="#kategori-profil" class="px-4 py-1.5 rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">Profil Wisata</a>
                <a href="#kategori-fasilitas" class="px-4 py-1.5 rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">Fasilitas</a>
                <a href="#kategori-wahana" class="px-4 py-1.5 rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">Wahana</a>
                <a href="#kategori-info_lain" class="px-4 py-1.5 rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">Informasi Lain</a>
            </div>
        </div>
    </section>

    @php
        $seksiKategori = [
            'profil' => [
                'judul' => 'Profil & Jam Operasional',
                'subjudul' => 'Gambaran umum, keunggulan mata air alami, dan jadwal kunjungan Taman Wisata Tirta Alam.',
                'badge' => 'bg-canvas text-primary',
                'accent' => 'bg-white',
            ],
            'fasilitas' => [
                'judul' => 'Fasilitas Utama Pengunjung',
                'subjudul' => '4 kolam renang dari mata air pegunungan, gazebo santai, kantin kuliner, hingga aula dan penginapan.',
                'badge' => 'bg-canvas text-primary',
                'accent' => 'bg-white',
            ],
            'wahana' => [
                'judul' => 'Wahana Rekreasi & Permainan',
                'subjudul' => 'Berbagai wahana seru yang ramah anak, remaja, hingga keluarga besar.',
                'badge' => 'bg-canvas text-primary',
                'accent' => 'bg-white',
            ],
            'info_lain' => [
                'judul' => 'Ketentuan & Informasi Lainnya',
                'subjudul' => 'Informasi penting seputar ketentuan kunjungan, asuransi, dan pembayaran resmi.',
                'badge' => 'bg-canvas text-primary-dark',
                'accent' => 'bg-white',
            ],
        ];
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-14">
        @foreach ($seksiKategori as $key => $meta)
            @php
                $items = $profils->get($key, collect());
            @endphp
            @if ($items->isNotEmpty())
                <section id="kategori-{{ $key }}" class="scroll-mt-24">
                    <div class="mb-6 pb-3 border-b border-muted/30 flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                        <div>
                            <h2 class="text-2xl font-extrabold text-primary-dark">{{ $meta['judul'] }}</h2>
                            <p class="text-sm text-muted mt-1">{{ $meta['subjudul'] }}</p>
                        </div>
                        <span class="inline-flex items-center self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold {{ $meta['badge'] }}">
                            {{ $items->count() }} Informasi
                        </span>
                    </div>

                    <div class="grid grid-cols-1 {{ $key === 'profil' || $key === 'info_lain' ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3' }} gap-6">
                        @foreach ($items as $item)
                            <article class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:shadow-md hover:border-primary transition overflow-hidden flex flex-col">
                                @if ($item->gambar)
                                    <div class="h-48 overflow-hidden bg-canvas">
                                        <img src="{{ asset('storage/' . $item->gambar) }}" alt="{{ $item->judul }}" class="w-full h-full object-cover">
                                    </div>
                                @else
                                    <div class="h-3 bg-primary"></div>
                                @endif

                                <div class="p-6 flex-1 flex flex-col {{ $meta['accent'] }}">
                                    <h3 class="text-lg font-bold text-primary-dark mb-2">{{ $item->judul }}</h3>
                                    <p class="text-sm text-muted leading-relaxed whitespace-pre-line flex-1">{{ $item->isi }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        @if ($profils->isEmpty())
            <div class="bg-white rounded-2xl border border-muted/30 p-12 text-center">
                <p class="text-base font-semibold text-primary-dark">Belum ada informasi profil wisata yang ditampilkan.</p>
                <p class="text-sm text-muted mt-1">Silakan kembali beberapa saat lagi.</p>
            </div>
        @endif

        <!-- Ajakan Melihat Tiket -->
        <section class="rounded-3xl bg-primary text-white p-8 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 shadow-md">
            <div>
                <h2 class="text-2xl font-extrabold">Siap Merencanakan Kunjungan ke Tirta Alam?</h2>
                <p class="text-sm text-canvas mt-1.5 max-w-xl">
                    Lihat daftar harga tiket masuk terbaru serta informasi fasilitas lengkap sebelum berkunjung bersama keluarga.
                </p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ route('tiket.info') }}" class="px-5 py-3 rounded-xl bg-white text-primary hover:bg-canvas font-bold text-sm shadow-sm transition">
                    Lihat Daftar Tiket
                </a>
                <a href="{{ route('fasilitas') }}" class="px-5 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 font-semibold text-sm transition">
                    Lihat Kolam &amp; Wahana
                </a>
            </div>
        </section>
    </div>
</x-public-layout>