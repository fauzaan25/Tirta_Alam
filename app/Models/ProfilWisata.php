<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProfilWisata extends Model
{
    use HasFactory;

    protected $table = 'profil_wisata';

    protected $fillable = [
        'judul',
        'isi',
        'kategori',
        'gambar',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * Scope untuk memfilter berdasarkan kategori profil.
     */
    public function scopeKategori(Builder $query, string $kategori): Builder
    {
        return $query->where('kategori', $kategori);
    }
}

