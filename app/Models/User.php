<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    /**
     * Batas maksimal transaksi berstatus "menunggu" (tiket + sewa) per pengunjung.
     */
    public const MAKS_BOOKING_MENUNGGU = 3;

    protected $table = 'user';

    /**
     * Kolom yang dapat diisi secara mass-assignment.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama',
        'email',
        'no_telepon',
        'password',
        'role',
    ];

    /**
     * Kolom yang disembunyikan saat serialisasi array/JSON.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Tipe casting atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Accessor untuk kompatibilitas Breeze ($user->name).
     */
    public function getNameAttribute(): string
    {
        return $this->attributes['nama'] ?? '';
    }

    /**
     * Mutator untuk kompatibilitas Breeze ($user->name = '...').
     */
    public function setNameAttribute($value): void
    {
        $this->attributes['nama'] = $value;
    }

    // ==========================================
    // Helper Pemeriksaan Role
    // ==========================================

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin->value;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Owner->value;
    }

    public function isKasir(): bool
    {
        return $this->role === Role::Kasir->value;
    }

    public function isPengunjung(): bool
    {
        return $this->role === Role::Pengunjung->value;
    }

    /**
     * Mengecek apakah user ini adalah satu-satunya akun admin yang tersisa.
     */
    public function isLastAdmin(): bool
    {
        return $this->isAdmin()
            && static::query()->where('role', Role::Admin->value)->count() <= 1;
    }

    /**
     * Menghitung total booking berstatus "menunggu" milik user (tiket + sewa).
     */
    public function jumlahBookingMenunggu(): int
    {
        return (int) $this->pembelianTikets()->where('status', 'menunggu')->count()
            + (int) $this->penyewaans()->where('status', 'menunggu')->count();
    }

    // ==========================================
    // Relasi Eloquent
    // ==========================================

    /**
     * Pembelian tiket yang dilakukan oleh user pengunjung ini.
     */
    public function pembelianTikets(): HasMany
    {
        return $this->hasMany(PembelianTiket::class, 'user_id');
    }

    /**
     * Penyewaan fasilitas aula/penginapan oleh user pengunjung ini.
     */
    public function penyewaans(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'user_id');
    }

    /**
     * Transaksi loket pembelian tiket yang dibuat oleh kasir/admin ini.
     */
    public function transaksiTiketKasir(): HasMany
    {
        return $this->hasMany(PembelianTiket::class, 'dibuat_oleh');
    }

    /**
     * Transaksi loket penyewaan yang dibuat oleh kasir/admin ini.
     */
    public function transaksiSewaKasir(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'dibuat_oleh');
    }

    /**
     * Pembayaran yang diverifikasi oleh kasir/admin ini.
     */
    public function verifikasiPembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'diverifikasi_oleh');
    }
}
