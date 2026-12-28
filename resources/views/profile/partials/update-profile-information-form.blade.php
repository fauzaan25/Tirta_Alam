<section>
    <header class="flex items-start gap-3 pb-4 border-b border-muted/20">
        <span class="w-9 h-9 rounded-xl bg-canvas border border-muted/30 text-primary flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
        </span>
        <div>
            <h2 class="text-base font-bold text-primary-dark">Informasi Profil Akun</h2>
            <p class="mt-0.5 text-xs text-muted">Perbarui nama lengkap, alamat email, dan nomor telepon yang aktif.</p>
        </div>
    </header>

    <form method="post" action="{{ route('profile.update') }}" x-data="{ submitting: false }" @submit="submitting = true" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <!-- Nama Lengkap -->
        <div>
            <x-input-label for="nama" value="Nama Lengkap" />
            <x-text-input id="nama" name="nama" type="text" :value="old('nama', $user->nama)" required autofocus autocomplete="name" placeholder="Masukkan nama lengkap" />
            <x-input-error :messages="$errors->get('nama')" />
        </div>

        <!-- Email & Nomor Telepon (Grid 2 Kolom Desktop) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <x-input-label for="email" value="Alamat Email" />
                <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" placeholder="nama@email.com" />
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div>
                <x-input-label for="no_telepon" value="Nomor Telepon / WhatsApp" />
                <x-text-input id="no_telepon" name="no_telepon" type="text" :value="old('no_telepon', $user->no_telepon)" required placeholder="08xxxxxxxxxx" />
                <x-input-error :messages="$errors->get('no_telepon')" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-3 border-t border-muted/20">
            <button type="submit" :disabled="submitting" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-xs shadow-sm hover:shadow-md transition disabled:opacity-70 disabled:cursor-wait">
                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-xs text-primary font-semibold flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Profil berhasil diperbarui.
                </p>
            @endif
        </div>
    </form>
</section>
