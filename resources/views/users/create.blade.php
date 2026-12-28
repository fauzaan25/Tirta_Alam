<x-dashboard-layout>
    <x-slot:header>
        Tambah Pengguna Baru
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-primary-dark transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Daftar Pengguna
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
            <div class="px-6 py-5 border-b border-muted/20 bg-canvas flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-primary-dark">Form Tambah Akun Pengguna</h3>
                    <p class="text-xs text-muted mt-0.5">Isi seluruh informasi akun dengan benar. Kata sandi otomatis di-hash demi keamanan.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('users.store') }}" x-data="{ submitting: false }" @submit="submitting = true" class="p-6 sm:p-7 space-y-6">
                @csrf

                <!-- Bagian 1: Identitas & Kontak -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </span>
                        <h4 class="text-sm font-bold text-primary-dark">Identitas &amp; Peran Akun</h4>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="nama" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Nama Lengkap <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama" id="nama" value="{{ old('nama') }}" required placeholder="Contoh: Ahmad Fauzi"
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('nama') ? 'border-red-400' : 'border-muted/30' }}">
                            @error('nama')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Alamat Email <span class="text-red-500">*</span>
                            </label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('email') ? 'border-red-400' : 'border-muted/30' }}">
                            @error('email')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="no_telepon" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Nomor Telepon / WhatsApp <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="no_telepon" id="no_telepon" value="{{ old('no_telepon') }}" required placeholder="08xxxxxxxxxx"
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('no_telepon') ? 'border-red-400' : 'border-muted/30' }}">
                            @error('no_telepon')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="role" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Peran (Role) Pengguna <span class="text-red-500">*</span>
                            </label>
                            <select name="role" id="role" required
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('role') ? 'border-red-400' : 'border-muted/30' }}">
                                <option value="">-- Pilih Role --</option>
                                <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin (Pengelola Penuh Sistem)</option>
                                <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner (Pemilik - Mode Pantau Read-Only)</option>
                                <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir (Petugas Loket &amp; Pembayaran)</option>
                                <option value="pengunjung" {{ old('role') === 'pengunjung' ? 'selected' : '' }}>Pengunjung (Pelanggan Wisata)</option>
                            </select>
                            @error('role')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Kata Sandi -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-muted/20">
                        <span class="w-7 h-7 rounded-lg bg-canvas border border-muted/30 text-primary flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </span>
                        <h4 class="text-sm font-bold text-primary-dark">Keamanan Kata Sandi</h4>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="password" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Kata Sandi <span class="text-red-500">*</span>
                            </label>
                            <input type="password" name="password" id="password" required placeholder="Minimal 8 karakter"
                                class="block w-full px-3.5 py-2.5 bg-white border rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary {{ $errors->has('password') ? 'border-red-400' : 'border-muted/30' }}">
                            @error('password')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold tracking-wide text-primary-dark mb-1.5">
                                Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                            </label>
                            <input type="password" name="password_confirmation" id="password_confirmation" required placeholder="Ulangi kata sandi"
                                class="block w-full px-3.5 py-2.5 bg-white border border-muted/30 rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary">
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-5 border-t border-muted/20">
                    <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold text-center transition">
                        Batal
                    </a>
                    <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm hover:shadow-md transition disabled:opacity-70 disabled:cursor-wait">
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengguna'">Simpan Pengguna</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-dashboard-layout>