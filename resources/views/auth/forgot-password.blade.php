<x-guest-layout>
    <div class="mb-6 text-center">
        <div class="w-11 h-11 mx-auto rounded-xl bg-canvas border border-muted/30 text-primary flex items-center justify-center mb-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
            </svg>
        </div>
        <h2 class="text-xl font-extrabold text-primary-dark">Lupa Kata Sandi</h2>
        <p class="text-xs text-muted mt-1.5 leading-relaxed">
            Masukkan alamat email yang terdaftar pada akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4 p-3.5 rounded-xl bg-canvas border border-muted/30 text-primary text-xs" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="pt-1 flex items-center justify-between gap-3">
            <a href="{{ route('login') }}" class="text-xs font-semibold text-muted hover:text-primary-dark transition">
                &larr; Kembali ke Masuk
            </a>
            <x-primary-button x-bind:disabled="submitting">
                <svg x-show="submitting" x-cloak class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="submitting ? 'Mengirim...' : 'Kirim Tautan Reset'">Kirim Tautan Reset</span>
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
