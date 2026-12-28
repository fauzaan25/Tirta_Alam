<x-dashboard-layout>
    <x-slot:header>
        Catat Pembayaran Tunai (Loket)
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('pembayaran.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Pembayaran
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
            <div class="px-6 py-5 border-b border-muted/20 bg-canvas flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-primary-dark">Form Pembayaran Tunai Langsung</h3>
                    <p class="text-xs text-muted mt-0.5">Tanpa unggahan file bukti. Status pembayaran otomatis <strong>Diverifikasi</strong> dan transaksi terkait ikut diperbarui.</p>
                </div>
            </div>

            @if ($tiketBelumBayar->isEmpty() && $sewaBelumBayar->isEmpty())
                <div class="p-10 text-center text-sm text-muted">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-canvas text-primary flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <p class="font-bold text-primary-dark">Tidak ada tagihan yang belum dibayar saat ini.</p>
                    <p class="text-xs text-muted mt-1">Seluruh pembelian tiket dan penyewaan aktif sudah memiliki catatan pembayaran terverifikasi.</p>
                </div>
            @else
                <form method="POST" action="{{ route('pembayaran.tunai.store') }}" x-data="{ submitting: false }" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                    @csrf

                    <!-- Pilih Tagihan -->
                    <div>
                        <label for="payable_key" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                            Pilih Transaksi Tagihan <span class="text-red-500">*</span>
                        </label>
                        <select name="payable_key" id="payable_key" required
                            class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('payable_key') ? 'border-red-400' : 'border-muted/30' }}">
                            <option value="">-- Pilih Transaksi Tiket atau Penyewaan --</option>

                            @if ($tiketBelumBayar->isNotEmpty())
                                <optgroup label="Pembelian Tiket Masuk">
                                    @foreach ($tiketBelumBayar as $t)
                                        @php $key = 'tiket:' . $t->id; @endphp
                                        <option value="{{ $key }}" {{ old('payable_key', $selectedKey) === $key ? 'selected' : '' }}>
                                            [TIKET] {{ $t->kode_tiket }} — {{ $t->nama_pembeli }} ({{ $t->jumlah }} org) — Rp{{ number_format((float) $t->total_harga, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif

                            @if ($sewaBelumBayar->isNotEmpty())
                                <optgroup label="Penyewaan Aula & Penginapan">
                                    @foreach ($sewaBelumBayar as $s)
                                        @php $key = 'sewa:' . $s->id; @endphp
                                        <option value="{{ $key }}" {{ old('payable_key', $selectedKey) === $key ? 'selected' : '' }}>
                                            [SEWA] {{ $s->kode_sewa }} — {{ $s->nama_penyewa }} ({{ $s->fasilitasSewa?->nama ?? '-' }}) — Rp{{ number_format((float) $s->total_harga, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                        @error('payable_key')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Catatan Petugas -->
                    <div>
                        <label for="catatan" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                            Catatan Petugas <span class="text-muted font-normal">(Opsional)</span>
                        </label>
                        <textarea name="catatan" id="catatan" rows="3" placeholder="Contoh: Dibayar tunai lunas di loket utama"
                            class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('catatan') ? 'border-red-400' : 'border-muted/30' }}">{{ old('catatan') }}</textarea>
                        @error('catatan')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Info Verifikasi Otomatis -->
                    <div class="p-4 rounded-xl bg-canvas border border-muted/30 text-xs text-primary-dark flex items-center gap-3">
                        <svg class="w-5 h-5 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Metode tercatat: <strong>Tunai (Loket)</strong> &bull; Diverifikasi langsung oleh <strong>{{ Auth::user()->nama }}</strong>.</span>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-4 border-t border-muted/20">
                        <a href="{{ route('pembayaran.index') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                            Batal
                        </a>
                        <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md active:scale-[0.99] transition disabled:opacity-70 disabled:cursor-wait">
                            <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Mencatat Pembayaran...' : 'Simpan Pembayaran Tunai'">Simpan Pembayaran Tunai</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-dashboard-layout>
