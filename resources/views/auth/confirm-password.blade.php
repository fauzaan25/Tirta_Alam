<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-xl font-extrabold text-primary-dark">Konfirmasi Kata Sandi</h2>
        <p class="text-xs text-muted mt-1.5 leading-relaxed">
            Area ini dilindungi keamanan ekstra. Silakan masukkan kata sandi Anda sebelum melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-5">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password"
                            type="password"
                            name="password"
                            required autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex justify-end pt-1">
            <x-primary-button x-bind:disabled="submitting" class="w-full py-3 text-sm">
                <span x-text="submitting ? 'Memeriksa...' : 'Konfirmasi'">Konfirmasi</span>
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
