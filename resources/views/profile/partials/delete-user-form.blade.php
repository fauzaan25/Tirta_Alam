<section class="space-y-5">
    <header class="flex items-start gap-3 pb-4 border-b border-red-100">
        <span class="w-9 h-9 rounded-xl bg-red-50 border border-red-100 text-red-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </span>
        <div>
            <h2 class="text-base font-bold text-red-800">Hapus Akun Permanen</h2>
            <p class="mt-0.5 text-xs text-muted leading-relaxed">
                Setelah akun dihapus, seluruh data akun Anda akan terhapus secara permanen. Pastikan Anda telah menyimpan informasi e-tiket atau bukti sewa yang masih dibutuhkan.
            </p>
        </div>
    </header>

    <button type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold text-xs shadow-sm transition">
        Hapus Akun Saya
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 space-y-5">
            @csrf
            @method('delete')

            <div>
                <h2 class="text-base font-bold text-primary-dark">
                    Apakah Anda yakin ingin menghapus akun ini?
                </h2>
                <p class="mt-1.5 text-xs text-muted leading-relaxed">
                    Tindakan ini bersifat permanen dan tidak dapat dibatalkan. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun.
                </p>
            </div>

            <div>
                <x-input-label for="password" value="Kata Sandi Konfirmasi" />
                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Masukkan kata sandi Anda"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-muted/20">
                <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 rounded-xl border border-muted/30 bg-white hover:bg-canvas text-primary-dark text-xs font-semibold transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm transition">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
