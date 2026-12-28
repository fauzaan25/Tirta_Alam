<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-xl font-extrabold text-primary-dark">Atur Ulang Kata Sandi</h2>
        <p class="text-xs text-muted mt-1">Masukkan kata sandi baru yang kuat untuk mengamankan akun Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-5">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password & Confirm -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="password" value="Kata Sandi Baru" />
                <x-text-input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
                <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi kata sandi baru" />
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        </div>

        <div class="flex items-center justify-end pt-2">
            <x-primary-button x-bind:disabled="submitting" class="w-full py-3 text-sm">
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Kata Sandi Baru'">Simpan Kata Sandi Baru</span>
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
