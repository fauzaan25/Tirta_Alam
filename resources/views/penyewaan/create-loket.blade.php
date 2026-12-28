<x-dashboard-layout>
    <x-slot:header>
        Input Penyewaan Loket (Walk-in)
    </x-slot>

    @php
        $hargaMap = $fasilitasList->mapWithKeys(fn ($f) => [$f->id => (float) $f->harga]);
        $namaMap = $fasilitasList->mapWithKeys(fn ($f) => [$f->id => $f->nama]);
        $defaultFasilitasId = old('fasilitas_sewa_id', $selectedFasilitasId ?: ($fasilitasList->first()?->id ?? ''));
    @endphp

    <div class="max-w-5xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('penyewaan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Penyewaan
            </a>
        </div>

        @if ($fasilitasList->isEmpty())
            <div class="bg-white rounded-2xl border border-muted/30 p-10 text-center shadow-sm">
                <p class="font-bold text-primary-dark">Tidak ada aula atau penginapan yang berstatus Tersedia saat ini.</p>
            </div>
        @else
            <div x-data="{
                    fasilitasId: '{{ $defaultFasilitasId }}',
                    tanggalMulai: '{{ old('tanggal_mulai', today()->toDateString()) }}',
                    tanggalSelesai: '{{ old('tanggal_selesai', today()->toDateString()) }}',
                    submitting: false,
                    hargaMap: @js($hargaMap),
                    namaMap: @js($namaMap),
                    jadwalMap: @js($jadwalMap),
                    get hargaPerHari() {
                        return Number(this.hargaMap[this.fasilitasId] ?? 0);
                    },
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
                    get jadwalAktif() {
                        return this.jadwalMap[this.fasilitasId] || [];
                    },
                    formatRupiah(nilai) {
                        return 'Rp' + new Intl.NumberFormat('id-ID').format(nilai);
                    }
                }" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Kartu Form Input Loket -->
                <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
                    <div class="px-6 py-5 border-b border-muted/20 bg-canvas flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-primary-dark">Form Penyewaan Atas Nama Pengunjung Langsung</h3>
                            <p class="text-xs text-muted mt-0.5">Sumber <strong>Loket</strong> &bull; status <strong>Terkonfirmasi</strong> &bull; pengecekan bentrok tetap aktif.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('penyewaan.loket.store') }}" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                        @csrf

                        <!-- Bagian 1: Pilihan Unit -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                                <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4"></path>
                                    </svg>
                                </span>
                                <h4 class="text-sm font-bold text-primary-dark">Unit Aula / Penginapan</h4>
                            </div>

                            <div>
                                <label for="fasilitas_sewa_id" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                    Pilih Aula / Penginapan <span class="text-red-500">*</span>
                                </label>
                                <select name="fasilitas_sewa_id" id="fasilitas_sewa_id" x-model="fasilitasId" required
                                    class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('fasilitas_sewa_id') ? 'border-red-400' : 'border-muted/30' }}">
                                    @foreach ($fasilitasList as $f)
                                        <option value="{{ $f->id }}">
                                            [{{ strtoupper($f->jenis) }}] {{ $f->nama }} — Rp{{ number_format((float) $f->harga, 0, ',', '.') }}/hari
                                        </option>
                                    @endforeach
                                </select>
                                @error('fasilitas_sewa_id')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Bagian 2: Data Penyewa (Grid 2 Kolom) -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                                <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                </span>
                                <h4 class="text-sm font-bold text-primary-dark">Identitas Penyewa</h4>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label for="nama_penyewa" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Nama Penyewa <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="nama_penyewa" id="nama_penyewa" value="{{ old('nama_penyewa') }}" required placeholder="Contoh: Ibu Rina"
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('nama_penyewa') ? 'border-red-400' : 'border-muted/30' }}">
                                    @error('nama_penyewa')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="no_telepon" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Nomor Telepon <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="no_telepon" id="no_telepon" value="{{ old('no_telepon') }}" required placeholder="08xxxxxxxxxx"
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('no_telepon') ? 'border-red-400' : 'border-muted/30' }}">
                                    @error('no_telepon')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 3: Jadwal Sewa (Grid 2 Kolom) -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                                <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </span>
                                <h4 class="text-sm font-bold text-primary-dark">Periode Tanggal Sewa</h4>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label for="tanggal_mulai" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                        Tanggal Mulai <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="tanggal_mulai" id="tanggal_mulai" x-model="tanggalMulai"
                                        @change="if (tanggalSelesai < tanggalMulai) tanggalSelesai = tanggalMulai"
                                        min="{{ today()->toDateString() }}" required
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tanggal_mulai') ? 'border-red-400' : 'border-muted/30' }}">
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
                                        class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('tanggal_selesai') ? 'border-red-400' : 'border-muted/30' }}">
                                    @error('tanggal_selesai')
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-5 border-t border-muted/20">
                            <a href="{{ route('penyewaan.index') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                                Batal
                            </a>
                            <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md active:scale-[0.99] transition disabled:opacity-70 disabled:cursor-wait">
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="submitting ? 'Memeriksa & Menyimpan...' : 'Simpan Penyewaan Loket'">Simpan Penyewaan Loket</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Kolom Kanan: Ringkasan Biaya + Jadwal Terisi Dinamis -->
                <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-muted/30 shadow-md overflow-hidden">
                        <div class="px-5 py-4 bg-primary text-white">
                            <p class="text-[10px] uppercase tracking-widest text-canvas font-semibold">Kalkulasi Real-Time</p>
                            <h4 class="text-sm font-bold" x-text="namaMap[fasilitasId] || 'Ringkasan Biaya Sewa'"></h4>
                        </div>
                        <div class="p-5 space-y-2.5 text-xs">
                            <div class="flex justify-between">
                                <span class="text-muted">Tarif per Hari</span>
                                <span class="font-semibold text-primary-dark" x-text="formatRupiah(hargaPerHari)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted">Durasi Sewa</span>
                                <span class="font-semibold" :class="jumlahHari > 0 ? 'text-primary' : 'text-red-600'"
                                    x-text="jumlahHari > 0 ? (jumlahHari + ' hari') : 'Rentang tanggal tidak valid'"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted">Petugas Loket</span>
                                <span class="font-semibold text-primary-dark">{{ Auth::user()->nama }}</span>
                            </div>
                            <div class="pt-3 border-t border-dashed border-muted/30 flex items-baseline justify-between">
                                <span class="font-bold text-primary-dark">Total Biaya</span>
                                <span class="text-2xl font-extrabold text-primary" x-text="formatRupiah(totalHarga)"></span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-5">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                            <h4 class="text-sm font-bold text-primary-dark">Jadwal Terisi pada Unit Terpilih</h4>
                        </div>
                        <p class="text-xs text-muted mb-4">Hindari memilih rentang tanggal yang beririsan dengan jadwal di bawah ini.</p>

                        <template x-if="jadwalAktif.length === 0">
                            <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-primary text-xs">
                                Belum ada jadwal aktif yang terisi pada unit ini. Seluruh tanggal mendatang tersedia.
                            </div>
                        </template>

                        <template x-if="jadwalAktif.length > 0">
                            <ul class="space-y-2 text-xs">
                                <template x-for="(j, i) in jadwalAktif" :key="i">
                                    <li class="p-3 rounded-xl bg-red-50/80 border border-red-100 flex items-center justify-between gap-2">
                                        <span class="font-semibold text-red-900" x-text="j.mulai === j.selesai ? j.mulai : (j.mulai + ' - ' + j.selesai)"></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-200 text-red-900" x-text="j.status"></span>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-dashboard-layout>
