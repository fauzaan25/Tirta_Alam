<x-guest-layout>
    <div class="mb-6 text-center">
        <div class="w-11 h-11 mx-auto rounded-xl bg-canvas border border-muted/30 text-primary flex items-center justify-center mb-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
            </svg>
        </div>
        <h2 class="text-xl font-extrabold text-primary-dark">Verifikasi Alamat Email</h2>
        <p class="text-xs text-muted mt-1.5 leading-relaxed">
            Terima kasih telah mendaftar! Silakan klik tautan verifikasi yang telah kami kirimkan ke email Anda. Jika belum menerima, klik tombol di bawah untuk mengirim ulang.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 p-3.5 rounded-xl bg-canvas border border-muted/30 font-medium text-xs text-primary">
            Tautan verifikasi baru telah dikirimkan ke alamat email yang Anda daftarkan.
        </div>
    @endif

    <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
            @csrf
            <x-primary-button class="w-full sm:w-auto">
                Kirim Ulang Email Verifikasi
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-xs font-semibold text-muted hover:text-red-600 underline transition">
                Keluar (Logout)
            </button>
        </form>
    </div>
</x-guest-layout>
