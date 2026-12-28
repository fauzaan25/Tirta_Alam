<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FasilitasSewa extends Model
{
    use HasFactory;

    protected $table = 'fasilitas_sewa';

    protected $fillable = [
        'jenis',
        'nama',
        'fasilitas',
        'harga',
        'status_ketersediaan',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
        ];
    }

    /**
     * Scope filter fasilitas yang tersedia.
     */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('status_ketersediaan', 'tersedia');
    }

    /**
     * Scope filter berdasarkan jenis (aula / penginapan).
     */
    public function scopeJenis(Builder $query, string $jenis): Builder
    {
        return $query->where('jenis', $jenis);
    }

    /**
     * Relasi ke riwayat penyewaan fasilitas ini.
     */
    public function penyewaans(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'fasilitas_sewa_id');
    }
}

