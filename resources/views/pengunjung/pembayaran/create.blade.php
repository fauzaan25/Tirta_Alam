<x-public-layout>
    <x-slot:title>
        Pembayaran {{ $jenis === 'tiket' ? $payable->kode_tiket : $payable->kode_sewa }} - Taman Wisata Tirta Alam
    </x-slot>

    @php
        $kode = $jenis === 'tiket' ? $payable->kode_tiket : $payable->kode_sewa;
        $backRoute = $jenis === 'tiket'
            ? route('pembelian-tiket.pengunjung.show', $payable)
            : route('penyewaan.pengunjung.show', $payable);
    @endphp

    <!-- Resort Hero Header -->
    <section class="relative bg-primary-dark text-white overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 rounded-full bg-canvas blur-3xl"></div>
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <a href="{{ $backRoute }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-canvas hover:text-white mb-4 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Detail {{ $jenis === 'tiket' ? 'E-Tiket' : 'Penyewaan' }}
            </a>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-white/10 text-canvas border border-white/15 mb-3">
                <svg class="w-3.5 h-3.5 text-canvas" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"></path>
                </svg>
                Konfirmasi Pembayaran Manual
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                {{ $pembayaranDitolak ? 'Unggah Ulang Bukti Pembayaran' : 'Konfirmasi & Unggah Bukti Pembayaran' }}
            </h1>
            <p class="text-sm text-canvas mt-1.5 max-w-2xl">
                Lakukan transfer bank atau scan QRIS sesuai nominal tagihan, lalu unggah bukti transaksi Anda untuk diverifikasi oleh petugas.
            </p>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <!-- Peringatan Jika Bukti Sebelumnya Ditolak -->
        @if ($pembayaranDitolak)
            <div class="mb-7 p-5 rounded-2xl bg-red-50 border border-red-200/90 text-red-900 text-sm flex items-start gap-3.5 shadow-sm">
                <div class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <p class="font-bold text-red-900">Bukti pembayaran sebelumnya ditolak oleh petugas:</p>
                    <p class="text-xs text-red-800 mt-1 bg-white/70 border border-red-200/70 rounded-lg px-3 py-2">&ldquo;{{ $pembayaranDitolak->catatan }}&rdquo;</p>
                    <p class="text-xs text-red-700 mt-2">Silakan unggah ulang bukti pembayaran yang jelas dan sesuai nominal pada formulir di samping.</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            <!-- Kolom Kiri: Rincian Tagihan & Tujuan Pembayaran -->
            <div class="lg:col-span-6 space-y-6" x-data="{ copied: null }">
                <!-- Kartu Tagihan -->
                <div class="bg-white rounded-2xl border border-muted/30 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 bg-primary text-white flex items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-semibold uppercase tracking-widest text-canvas">
                                {{ $jenis === 'tiket' ? 'Tagihan Pembelian Tiket' : 'Tagihan Penyewaan Fasilitas' }}
                            </span>
                            <p class="font-mono text-lg font-extrabold tracking-wide mt-0.5">{{ $kode }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-amber-400/20 text-amber-100 border border-amber-300/40">
                            Menunggu Pembayaran
                        </span>
                    </div>

                    <div class="p-6">
                        <div class="space-y-2.5 text-xs text-muted pb-4 border-b border-muted/20">
                            @if ($jenis === 'tiket')
                                <div class="flex justify-between gap-2">
                                    <span>Jenis Tiket</span>
                                    <span class="font-bold text-primary-dark text-right">{{ $payable->tiket?->nama_tiket ?? '-' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>Tanggal Kunjungan</span>
                                    <span class="font-semibold text-primary-dark">{{ $payable->tanggal_kunjungan->format('d M Y') }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>Jumlah Pengunjung</span>
                                    <span class="font-semibold text-primary-dark">{{ $payable->jumlah }} orang</span>
                                </div>
                            @else
                                <div class="flex justify-between gap-2">
                                    <span>Unit Fasilitas</span>
                                    <span class="font-bold text-primary-dark text-right">{{ $payable->fasilitasSewa?->nama ?? '-' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>Jadwal Sewa</span>
                                    <span class="font-semibold text-primary-dark text-right">{{ $payable->tanggal_mulai->format('d M Y') }} &ndash; {{ $payable->tanggal_selesai->format('d M Y') }} ({{ $payable->jumlah_hari }} hari)</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>Nama Penyewa</span>
                                    <span class="font-semibold text-primary-dark">{{ $payable->nama_penyewa }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="pt-4 flex items-baseline justify-between">
                            <div>
                                <span class="block text-sm font-bold text-primary-dark">Total Tagihan</span>
                                <span class="block text-[11px] text-muted">Transfer sesuai nominal tepat</span>
                            </div>
                            <span class="text-2xl font-extrabold text-primary tracking-tight">
                                Rp{{ number_format((float) $payable->total_harga, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Rekening Bank Tujuan & QRIS -->
                <div class="bg-white rounded-2xl border border-muted/30 shadow-sm p-6 space-y-5">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-8 h-8 rounded-xl bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-primary-dark">Rekening Transfer Bank Resmi</h2>
                            <p class="text-[11px] text-muted">Pilih salah satu rekening resmi Taman Wisata Tirta Alam di bawah ini.</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach ($configPembayaran['rekening'] ?? [] as $rek)
                            <div class="p-4 rounded-xl bg-canvas border border-muted/30 hover:border-primary transition flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold text-primary">{{ $rek['bank'] }}</p>
                                    <p class="font-mono text-base font-extrabold text-primary-dark mt-0.5 tracking-wide">{{ $rek['nomor'] }}</p>
                                    <p class="text-[11px] text-muted">a.n. {{ $rek['atas_nama'] }}</p>
                                </div>
                                <button type="button"
                                    @click="navigator.clipboard?.writeText('{{ $rek['nomor'] }}'); copied = '{{ $rek['nomor'] }}'; setTimeout(() => copied = null, 2000)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-canvas border border-muted/30 hover:border-primary text-xs font-semibold text-primary shadow-sm transition shrink-0">
                                    <span x-show="copied !== '{{ $rek['nomor'] }}'">Salin</span>
                                    <span x-show="copied === '{{ $rek['nomor'] }}'" x-cloak class="text-primary">Tersalin!</span>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <!-- Informasi QRIS -->
                    @if (! empty($configPembayaran['qris']))
                        <div class="pt-4 border-t border-muted/20">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-muted mb-3">Alternatif Pembayaran QRIS</h3>
                            <div class="p-4 rounded-xl bg-canvas border border-muted/30 flex flex-col sm:flex-row items-center gap-4">
                                <div class="w-24 h-24 rounded-xl bg-white border-2 border-dashed border-primary flex flex-col items-center justify-center text-primary shrink-0 p-2 text-center shadow-sm">
                                    <svg class="w-8 h-8 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                                    </svg>
                                    <span class="text-[10px] font-extrabold tracking-wider">QRIS RESMI</span>
                                </div>
                                <div class="text-xs text-primary-dark space-y-1">
                                    <p class="font-bold text-primary-dark">{{ $configPembayaran['qris']['nama_merchant'] }}</p>
                                    <p class="font-mono text-[11px] text-muted">NMID: {{ $configPembayaran['qris']['nmid'] }}</p>
                                    <p class="text-[11px] text-muted leading-relaxed">{{ $configPembayaran['qris']['catatan'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kolom Kanan: Form Unggah Bukti Pembayaran -->
            <div class="lg:col-span-6">
                <div class="bg-white rounded-2xl border border-muted/30 shadow-md overflow-hidden lg:sticky lg:top-24">
                    <div class="px-6 py-5 bg-canvas border-b border-muted/20 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-primary-dark">Form Unggah Bukti Pembayaran</h2>
                            <p class="text-xs text-muted">Bukti disimpan secara privat dan terenkripsi aksesnya hanya bagi Anda &amp; petugas.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pembayaran.pengunjung.store', ['jenis' => $jenis, 'id' => $payable->id]) }}" enctype="multipart/form-data"
                        x-data="{ previewUrl: null, fileName: '', fileSize: '', isPdf: false, submitting: false }"
                        @submit="submitting = true"
                        class="p-6 sm:p-7 space-y-6">
                        @csrf

                        <!-- Metode Pembayaran -->
                        <div>
                            <label for="metode" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Metode Pembayaran <span class="text-red-500">*</span>
                            </label>
                            <select name="metode" id="metode" required
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('metode') ? 'border-red-400' : 'border-muted/30' }}">
                                <option value="transfer_bank" {{ old('metode', 'transfer_bank') === 'transfer_bank' ? 'selected' : '' }}>Transfer Bank (BRI / BCA / Mandiri)</option>
                                <option value="qris" {{ old('metode') === 'qris' ? 'selected' : '' }}>QRIS (E-Wallet / Mobile Banking)</option>
                            </select>
                            @error('metode')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Dropzone Upload Bukti -->
                        <div>
                            <label for="bukti_pembayaran" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                File Bukti Pembayaran <span class="text-red-500">*</span>
                            </label>

                            <label for="bukti_pembayaran" class="block rounded-2xl border-2 border-dashed {{ $errors->has('bukti_pembayaran') ? 'border-red-300 bg-red-50/30' : 'border-muted/40 hover:border-primary hover:bg-canvas bg-canvas' }} p-5 text-center cursor-pointer transition">
                                <div class="w-11 h-11 mx-auto rounded-xl bg-white border border-muted/30 shadow-sm flex items-center justify-center text-primary mb-2.5">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                    </svg>
                                </div>
                                <p class="text-xs font-bold text-primary-dark" x-text="fileName ? fileName : 'Klik untuk memilih foto struk atau file PDF'"></p>
                                <p class="text-[11px] text-muted mt-1" x-text="fileSize ? ('Ukuran file: ' + fileSize) : 'Format JPG, JPEG, PNG, atau PDF &bull; Maksimal 2 MB'"></p>

                                <input type="file" name="bukti_pembayaran" id="bukti_pembayaran" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required
                                    @change="
                                        const file = $event.target.files[0];
                                        if (!file) { previewUrl = null; fileName = ''; fileSize = ''; isPdf = false; return; }
                                        fileName = file.name;
                                        fileSize = (file.size / 1024) > 1024 ? ((file.size / (1024 * 1024)).toFixed(2) + ' MB') : (Math.round(file.size / 1024) + ' KB');
                                        isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                                        previewUrl = isPdf ? file.name : URL.createObjectURL(file);
                                    "
                                    class="sr-only">
                            </label>
                            @error('bukti_pembayaran')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            <!-- Pratinjau Gambar / PDF -->
                            <template x-if="previewUrl && !isPdf">
                                <div class="mt-3 p-3 rounded-xl bg-canvas border border-muted/30">
                                    <p class="text-[11px] font-semibold text-primary mb-2">Pratinjau Bukti Pembayaran:</p>
                                    <img :src="previewUrl" alt="Pratinjau bukti" class="max-h-56 mx-auto w-auto rounded-lg border border-muted/30 object-contain shadow-sm">
                                </div>
                            </template>
                            <template x-if="previewUrl && isPdf">
                                <div class="mt-3 p-3.5 rounded-xl bg-canvas border border-muted/30 text-xs text-primary-dark font-semibold flex items-center gap-2">
                                    <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                    </svg>
                                    <span>Dokumen PDF siap diunggah: <span x-text="previewUrl"></span></span>
                                </div>
                            </template>
                        </div>

                        <!-- Catatan Pengirim -->
                        <div>
                            <label for="catatan" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Catatan Pengirim <span class="text-muted font-normal">(Opsional)</span>
                            </label>
                            <textarea name="catatan" id="catatan" rows="3" placeholder="Contoh: Transfer dari rekening BCA a.n. Budi Santoso"
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('catatan') ? 'border-red-400' : 'border-muted/30' }}">{{ old('catatan') }}</textarea>
                            @error('catatan')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Petunjuk Singkat -->
                        @if (! empty($configPembayaran['petunjuk']))
                            <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-[11px] text-muted space-y-1.5">
                                <p class="font-bold text-primary-dark mb-1">Petunjuk Pembayaran:</p>
                                @foreach ($configPembayaran['petunjuk'] as $step)
                                    <p class="flex items-start gap-2">
                                        <span class="text-primary font-bold">&bull;</span>
                                        <span>{{ $step }}</span>
                                    </p>
                                @endforeach
                            </div>
                        @endif

                        <!-- Tombol Aksi -->
                        <div class="pt-4 border-t border-muted/20 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3">
                            <a href="{{ $backRoute }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                                Batal
                            </a>
                            <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md active:scale-[0.99] transition duration-150 disabled:opacity-70 disabled:cursor-wait">
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="submitting ? 'Mengunggah Bukti...' : 'Kirim Bukti Pembayaran'">Kirim Bukti Pembayaran</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-public-layout>
