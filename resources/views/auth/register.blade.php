<x-guest-layout>
    <div class="mb-7 text-center">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-canvas text-primary border border-muted/30 mb-2.5">
            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
            </svg>
            Pendaftaran Pengunjung Baru
        </span>
        <h2 class="text-2xl font-extrabold tracking-tight text-primary-dark">Registrasi Akun Pengunjung</h2>
        <p class="text-xs text-muted mt-1.5">Buat akun untuk memesan tiket masuk online, menyewa aula/penginapan, dan memantau riwayat Anda.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-5">
        @csrf

        <!-- Nama Lengkap -->
        <div>
            <x-input-label for="nama" value="Nama Lengkap" />
            <x-text-input id="nama" type="text" name="nama" :value="old('nama')" required autofocus autocomplete="name" placeholder="Contoh: Budi Santoso" />
            <x-input-error :messages="$errors->get('nama')" />
        </div>

        <!-- Email & Nomor Telepon (Grid 2 Kolom di Desktop) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="email" value="Alamat Email" />
                <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nama@email.com" />
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div>
                <x-input-label for="no_telepon" value="Nomor Telepon / WhatsApp" />
                <x-text-input id="no_telepon" type="text" name="no_telepon" :value="old('no_telepon')" required placeholder="08xxxxxxxxxx" />
                <x-input-error :messages="$errors->get('no_telepon')" />
            </div>
        </div>

        <!-- Kata Sandi & Konfirmasi (Grid 2 Kolom di Desktop) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-muted/20">
            <div>
                <x-input-label for="password" value="Kata Sandi" />
                <x-text-input id="password"
                                type="password"
                                name="password"
                                required autocomplete="new-password"
                                placeholder="Minimal 8 karakter" />
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
                <x-text-input id="password_confirmation"
                                type="password"
                                name="password_confirmation" required autocomplete="new-password"
                                placeholder="Ulangi kata sandi" />
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        </div>

        <div class="pt-1">
            <button type="submit" :disabled="submitting" class="w-full inline-flex items-center justify-center gap-2 py-3 px-5 bg-primary hover:bg-primary-dark text-white font-bold rounded-xl shadow-sm hover:shadow-md active:scale-[0.99] text-sm transition duration-150 disabled:opacity-70 disabled:cursor-wait">
                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="submitting ? 'Mendaftarkan Akun...' : 'Daftar Akun Pengunjung'">Daftar Akun Pengunjung</span>
            </button>
        </div>

        <div class="text-center pt-4 border-t border-muted/20">
            <span class="text-xs text-muted">Sudah memiliki akun?</span>
            <a class="text-xs text-primary hover:text-primary-dark font-bold ml-1 hover:underline transition" href="{{ route('login') }}">
                Masuk di sini
            </a>
        </div>
    </form>
</x-guest-layout>
