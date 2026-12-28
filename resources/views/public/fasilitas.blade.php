<x-public-layout>
    <x-slot:title>
        Kolam Renang, Fasilitas &amp; Wahana - Taman Wisata Tirta Alam
    </x-slot>

    <!-- Header Halaman -->
    <section class="bg-primary text-white py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-canvas border border-white/20 mb-3">
                Rekreasi Keluarga Sagalaherang
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Fasilitas, Kolam Renang &amp; Wahana</h1>
            <p class="text-sm sm:text-base text-canvas mt-2 max-w-2xl">
                Nikmati 4 kolam renang dari mata air pegunungan alami, beragam wahana permainan seru, serta fasilitas aula dan penginapan nyaman.
            </p>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-14">
        <!-- Fasilitas Utama -->
        @php
            $fasilitasItems = $profils->get('fasilitas', collect());
            $wahanaItems = $profils->get('wahana', collect());
        @endphp

        <section>
            <div class="mb-6">
                <span class="text-xs font-bold uppercase tracking-wider text-primary">Area Wisata</span>
                <h2 class="text-2xl font-extrabold text-primary-dark mt-1">Kolam Renang &amp; Fasilitas Pendukung</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse ($fasilitasItems as $item)
                    <article class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col sm:flex-row">
                        @if ($item->gambar)
                            <div class="sm:w-44 h-44 sm:h-auto shrink-0 bg-canvas">
                                <img src="{{ asset('storage/' . $item->gambar) }}" alt="{{ $item->judul }}" class="w-full h-full object-cover">
                            </div>
                        @else
                            <div class="sm:w-28 bg-primary flex items-center justify-center p-6 text-white shrink-0">
                                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                                </svg>
                            </div>
                        @endif
                        <div class="p-6 flex-1">
                            <h3 class="text-lg font-bold text-primary-dark mb-2">{{ $item->judul }}</h3>
                            <p class="text-sm text-muted leading-relaxed">{{ $item->isi }}</p>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-muted/30 p-8 text-center text-sm text-muted">
                        Data fasilitas belum tersedia.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Wahana Permainan -->
        <section>
            <div class="mb-6">
                <span class="text-xs font-bold uppercase tracking-wider text-primary">Hiburan &amp; Petualangan</span>
                <h2 class="text-2xl font-extrabold text-primary-dark mt-1">Wahana Permainan Keluarga</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($wahanaItems as $item)
                    <article class="bg-white rounded-2xl border border-muted/30 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col">
                        @if ($item->gambar)
                            <div class="h-44 bg-canvas overflow-hidden">
                                <img src="{{ asset('storage/' . $item->gambar) }}" alt="{{ $item->judul }}" class="w-full h-full object-cover">
                            </div>
                        @else
                            <div class="h-2.5 bg-primary"></div>
                        @endif
                        <div class="p-6 flex-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary mb-2.5">Wahana</span>
                            <h3 class="text-lg font-bold text-primary-dark mb-2">{{ $item->judul }}</h3>
                            <p class="text-sm text-muted leading-relaxed">{{ $item->isi }}</p>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-muted/30 p-8 text-center text-sm text-muted">
                        Data wahana belum tersedia.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Aula & Penginapan -->
        @if ($fasilitasSewa->isNotEmpty())
            <section id="aula-penginapan" class="scroll-mt-24">
                <div class="mb-6">
                    <span class="text-xs font-bold uppercase tracking-wider text-primary">Sewa Harian</span>
                    <h2 class="text-2xl font-extrabold text-primary-dark mt-1">Aula Pertemuan &amp; Penginapan</h2>
                    <p class="text-sm text-muted mt-1">Informasi fasilitas sewa aula dan kamar penginapan yang tersedia di kawasan Taman Wisata Tirta Alam.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($fasilitasSewa as $fs)
                        <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-6 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase {{ $fs->jenis === 'aula' ? 'bg-canvas text-primary' : 'bg-canvas text-primary' }}">
                                        {{ $fs->jenis }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-primary bg-canvas px-2 py-0.5 rounded">Tersedia</span>
                                </div>
                                <h3 class="text-lg font-bold text-primary-dark">{{ $fs->nama }}</h3>
                                <p class="text-xs text-muted mt-2 leading-relaxed">{{ $fs->fasilitas }}</p>
                            </div>
                            <div class="mt-5 pt-4 border-t border-muted/20 flex items-baseline justify-between">
                                <span class="text-xs text-muted">Harga Sewa</span>
                                <span class="text-lg font-extrabold text-primary">
                                    Rp{{ number_format((float) $fs->harga, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-muted">/ hari</span>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-public-layout>