<x-public-layout>
    <x-slot:title>
        Ajukan Sewa {{ $fasilitasSewa->nama }} - Taman Wisata Tirta Alam
    </x-slot>

    <!-- Resort Hero Header -->
    <section class="relative bg-primary-dark text-white overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 rounded-full bg-canvas blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 w-72 h-72 rounded-full bg-canvas blur-3xl"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <a href="{{ route('sewa.show', $fasilitasSewa) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-canvas hover:text-white mb-4 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Detail {{ $fasilitasSewa->nama }}
            </a>

            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-white/10 text-canvas border border-white/15 backdrop-blur-sm mb-3">
                        <svg class="w-3.5 h-3.5 text-canvas" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"></path>
                        </svg>
                        Reservasi {{ ucfirst($fasilitasSewa->jenis) }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">{{ $fasilitasSewa->nama }}</h1>
                    <p class="text-sm text-canvas mt-1.5">
                        Periksa kalender ketersediaan di samping dan tentukan jadwal sewa Anda tanpa bentrok.
                    </p>
                </div>

                <div class="bg-white/10 border border-white/15 backdrop-blur-sm rounded-2xl px-5 py-3 shrink-0">
                    <span class="block text-[10px] uppercase tracking-widest text-canvas font-semibold">Tarif Sewa Harian</span>
                    <span class="text-xl sm:text-2xl font-extrabold text-white">
                        Rp{{ number_format((float) $fasilitasSewa->harga, 0, ',', '.') }}
                        <span class="text-xs font-normal text-canvas">/ hari</span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start" x-data="{
                hargaPerHari: {{ (float) $fasilitasSewa->harga }},
                tanggalMulai: '{{ old('tanggal_mulai', today()->toDateString()) }}',
                tanggalSelesai: '{{ old('tanggal_selesai', today()->toDateString()) }}',
                submitting: false,
                get jumlahHari() {
                    if (!this.tanggalMulai || !this.tanggalSelesai) return 1;
                    const mulai = new Date(this.tanggalMulai + 'T00:00:00');
                    const selesai = new Date(this.tanggalSelesai + 'T00:00:00');
                    const diff = Math.round((selesai - mulai) / (1000 * 60 * 60 * 24));
                    return diff >= 0 ? diff + 1 : 0;
                },
                get totalHarga() {
                    return this.jumlahHari > 0 ? this.hargaPerHari * this.jumlahHari : 0;
                },
                formatRupiah(nilai) {
                    return 'Rp' + new Intl.NumberFormat('id-ID').format(nilai);
                }
            }">

            <!-- Kartu Form Pengajuan Sewa -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-muted/30 shadow-sm overflow-hidden">
                <div class="px-6 py-5 bg-canvas border-b border-muted/20 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-primary-dark">Formulir Pengajuan Penyewaan</h2>
                        <p class="text-xs text-muted">Ketersediaan tanggal dicek otomatis agar tidak bentrok dengan jadwal aktif lain.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('penyewaan.pengunjung.store', $fasilitasSewa) }}" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                    @csrf

                    <!-- Bagian 1: Identitas Penyewa (2 Kolom Desktop) -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                            <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-primary-dark">Data Penanggung Jawab</h3>
                                <p class="text-[11px] text-muted">Digunakan untuk konfirmasi jadwal dan koordinasi saat kedatangan.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="nama_penyewa" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                    Nama Penyewa <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="nama_penyewa" id="nama_penyewa" value="{{ old('nama_penyewa', Auth::user()->nama) }}" required placeholder="Contoh: Budi Santoso"
                                    class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('nama_penyewa') ? 'border-red-400' : 'border-muted/30' }}">
                                @error('nama_penyewa')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="no_telepon" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                    Nomor Telepon / WhatsApp <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="no_telepon" id="no_telepon" value="{{ old('no_telepon', Auth::user()->no_telepon) }}" required placeholder="08xxxxxxxxxx"
                                    class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('no_telepon') ? 'border-red-400' : 'border-muted/30' }}">
                                @error('no_telepon')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Jadwal Penyewaan (2 Kolom Desktop) -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                            <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-primary-dark">Periode Tanggal Sewa</h3>
                                <p class="text-[11px] text-muted">Durasi dihitung inklusif (sewa 1 hari: tanggal mulai = tanggal selesai).</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="tanggal_mulai" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                    Tanggal Mulai <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="tanggal_mulai" id="tanggal_mulai" x-model="tanggalMulai"
                                    @change="if (tanggalSelesai < tanggalMulai) tanggalSelesai = tanggalMulai"
                                    min="{{ today()->toDateString() }}" required
                                    class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tanggal_mulai') ? 'border-red-400' : 'border-muted/30' }}">
                                @error('tanggal_mulai')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="tanggal_selesai" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                    Tanggal Selesai <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="tanggal_selesai" id="tanggal_selesai" x-model="tanggalSelesai"
                                    :min="tanggalMulai || '{{ today()->toDateString() }}'" required
                                    class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tanggal_selesai') ? 'border-red-400' : 'border-muted/30' }}">
                                @error('tanggal_selesai')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Panel Ringkasan Biaya Real-Time -->
                    <div class="rounded-2xl bg-canvas border border-muted/30 p-5 space-y-3">
                        <div class="flex items-center justify-between text-xs text-muted">
                            <span>Tarif {{ ucfirst($fasilitasSewa->jenis) }} per Hari</span>
                            <span class="font-semibold text-primary-dark" x-text="formatRupiah(hargaPerHari)"></span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-muted">
                            <span>Durasi Sewa (Inklusif)</span>
                            <span class="font-semibold" :class="jumlahHari > 0 ? 'text-primary' : 'text-red-600'"
                                x-text="jumlahHari > 0 ? (jumlahHari + ' hari') : 'Rentang tanggal tidak valid'"></span>
                        </div>
                        <div class="pt-3 border-t border-dashed border-muted/30 flex items-baseline justify-between">
                            <div>
                                <span class="block text-sm font-bold text-primary-dark">Estimasi Total Biaya</span>
                                <span class="block text-[11px] text-primary">Status awal pengajuan: Menunggu Konfirmasi</span>
                            </div>
                            <span class="text-2xl font-extrabold text-primary tracking-tight" x-text="formatRupiah(totalHarga)"></span>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="pt-4 border-t border-muted/20 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3">
                        <a href="{{ route('sewa.show', $fasilitasSewa) }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                            Batal
                        </a>
                        <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md active:scale-[0.99] transition duration-150 disabled:opacity-70 disabled:cursor-wait">
                            <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Memeriksa Jadwal...' : 'Ajukan Penyewaan'">Ajukan Penyewaan</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Kolom Kanan: Kalender & Daftar Jadwal Terisi -->
            <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-24">
                <x-kalender-ketersediaan :tanggal-terisi="$tanggalTerisi" :jadwal-list="$jadwalTerisi" />
            </div>
        </div>
    </div>
</x-public-layout>
