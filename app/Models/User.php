<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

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
        return $this->role === 'admin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isKasir(): bool
    {
        return $this->role === 'kasir';
    }

    public function isPengunjung(): bool
    {
        return $this->role === 'pengunjung';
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
