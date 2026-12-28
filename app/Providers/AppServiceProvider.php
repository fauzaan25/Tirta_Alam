<?php

namespace App\Providers;

use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Alias polimorfik agar nama class internal tidak terekspos di kolom payable_type.
        // Key FQCN ditempatkan setelah alias agar baris lama ber-payable_type FQCN tetap
        // dapat di-resolve relasinya (tanpa ClassMorphViolationException) sebelum migrasi,
        // sedangkan penulisan baru selalu memakai alias pertama ("tiket"/"sewa").
        Relation::enforceMorphMap([
            'tiket' => PembelianTiket::class,
            'sewa' => Penyewaan::class,
            PembelianTiket::class => PembelianTiket::class,
            Penyewaan::class => Penyewaan::class,
        ]);

        // Kebijakan kekuatan kata sandi minimum (tanpa panggilan jaringan uncompromised()).
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers());
    }
}
