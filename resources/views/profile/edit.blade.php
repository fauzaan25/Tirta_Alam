@php
    $useDashboard = in_array(Auth::user()->role, ['admin', 'owner', 'kasir']);
    $layout = $useDashboard ? 'layouts.dashboard' : 'layouts.public';
@endphp

@extends($layout)

@section('header')
    Pengaturan Akun Saya
@endsection

@section('content')
<div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header Profil -->
    <div class="bg-primary-dark rounded-2xl p-6 sm:p-7 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/15 border border-white/25 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-xl uppercase shrink-0">
                {{ substr(Auth::user()->nama ?? 'U', 0, 2) }}
            </div>
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">Pengaturan Akun Saya</h2>
                <p class="text-xs sm:text-sm text-canvas mt-0.5">Kelola data profil pribadi, nomor telepon, dan keamanan kata sandi akun Anda.</p>
            </div>
        </div>

        <span class="inline-flex items-center self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/15 text-canvas border border-white/20">
            Role: {{ Auth::user()->role }}
        </span>
    </div>

    <!-- Informasi Profil -->
    <div class="bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
        <div class="p-6 sm:p-7">
            @include('profile.partials.update-profile-information-form')
        </div>
    </div>

    <!-- Ubah Kata Sandi -->
    <div class="bg-white rounded-2xl shadow-sm border border-muted/30 overflow-hidden">
        <div class="p-6 sm:p-7">
            @include('profile.partials.update-password-form')
        </div>
    </div>

    <!-- Hapus Akun (Non-Admin) -->
    @if (!Auth::user()->isAdmin())
        <div class="bg-white rounded-2xl shadow-sm border border-red-200/80 overflow-hidden">
            <div class="p-6 sm:p-7">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    @endif
</div>
@endsection
