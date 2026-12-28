<x-guest-layout>
    <div class="mb-7 text-center">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-canvas text-primary border border-muted/30 mb-2.5">
            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
            </svg>
            Akses Akun
        </span>
        <h2 class="text-2xl font-extrabold tracking-tight text-primary-dark">Masuk ke Sistem</h2>
        <p class="text-xs text-muted mt-1.5">Silakan masukkan alamat email dan kata sandi akun Anda untuk melanjutkan.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-5 p-3.5 rounded-xl bg-canvas border border-muted/30 text-primary text-xs" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-muted">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </span>
                <x-text-input id="email" class="pl-10" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
            </div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" value="Kata Sandi" />
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-muted">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </span>
                <x-text-input id="password" class="pl-10"
                                type="password"
                                name="password"
                                required autocomplete="current-password"
                                placeholder="Masukkan kata sandi Anda" />
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="flex items-center justify-between text-xs pt-0.5">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded border-muted/40 text-primary shadow-sm focus:ring-primary/25" name="remember">
                <span class="text-muted font-medium">Ingat Saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-primary hover:text-primary-dark font-semibold hover:underline transition" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <div class="pt-1">
            <button type="submit" :disabled="submitting" class="w-full inline-flex items-center justify-center gap-2 py-3 px-5 bg-primary hover:bg-primary-dark text-white font-bold rounded-xl shadow-sm hover:shadow-md active:scale-[0.99] text-sm transition duration-150 disabled:opacity-70 disabled:cursor-wait">
                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="submitting ? 'Memverifikasi...' : 'Masuk'">Masuk</span>
            </button>
        </div>

        <div class="text-center pt-5 border-t border-muted/20">
            <span class="text-xs text-muted">Belum memiliki akun pengunjung?</span>
            <a class="text-xs text-primary hover:text-primary-dark font-bold ml-1 hover:underline transition" href="{{ route('register') }}">
                Daftar sekarang
            </a>
        </div>
    </form>
</x-guest-layout>
