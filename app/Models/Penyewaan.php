<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Penyewaan extends Model
{
    use HasFactory;

    protected $table = 'penyewaan';

    protected $fillable = [
        'kode_sewa',
        'user_id',
        'fasilitas_sewa_id',
        'nama_penyewa',
        'no_telepon',
        'tanggal_mulai',
        'tanggal_selesai',
        'total_harga',
        'sumber',
        'status',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'total_harga' => 'decimal:2',
        ];
    }

    /**
     * Menghasilkan kode penyewaan unik dengan format SWA-YYYYMMDD-XXXX.
     */
    public static function generateKodeSewa(): string
    {
        $prefix = 'SWA-' . now()->format('Ymd') . '-';

        $lastKode = static::where('kode_sewa', 'like', $prefix . '%')
            ->orderByDesc('kode_sewa')
            ->value('kode_sewa');

        $nextNumber = $lastKode ? ((int) substr($lastKode, -4)) + 1 : 1;

        do {
            $kode = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (static::where('kode_sewa', $kode)->exists());

        return $kode;
    }

    /**
     * Menghitung durasi sewa dalam hari secara inklusif (mulai s/d selesai + 1).
     */
    public function getJumlahHariAttribute(): int
    {
        if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            return 1;
        }

        return (int) $this->tanggal_mulai->diffInDays($this->tanggal_selesai) + 1;
    }

    /**
     * Label status penyewaan berbahasa Indonesia.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu',
            'terkonfirmasi' => 'Terkonfirmasi',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * User akun penyewa (jika lewat online). Nullable untuk walk-in loket.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Petugas loket/kasir yang membuat entri sewa ini (jika walk-in).
     */
    public function petugasKasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * Fasilitas yang disewa (aula atau penginapan).
     */
    public function fasilitasSewa(): BelongsTo
    {
        return $this->belongsTo(FasilitasSewa::class, 'fasilitas_sewa_id');
    }

    /**
     * Riwayat pembayaran polimorfik.
     */
    public function pembayarans(): MorphMany
    {
        return $this->morphMany(Pembayaran::class, 'payable');
    }

    /**
     * Data pembayaran terbaru (polimorfik).
     */
    public function pembayaran(): MorphOne
    {
        return $this->morphOne(Pembayaran::class, 'payable')->latestOfMany();
    }

    // ==========================================
    // Query Scopes
    // ==========================================

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeSumber(Builder $query, string $sumber): Builder
    {
        return $query->where('sumber', $sumber);
    }

    /**
     * Scope terpusat untuk memeriksa apakah ada jadwal sewa aktif
     * (berstatus menunggu atau terkonfirmasi) yang bentrok pada fasilitas sama.
     */
    public function scopeBentrok(Builder $query, int $fasilitasId, string $tanggalMulai, string $tanggalSelesai, ?int $abaikanId = null): Builder
    {
        return $query->where('fasilitas_sewa_id', $fasilitasId)
            ->whereIn('status', ['menunggu', 'terkonfirmasi'])
            ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->where(function ($q) use ($tanggalMulai, $tanggalSelesai) {
                $q->whereDate('tanggal_mulai', '<=', $tanggalSelesai)
                  ->whereDate('tanggal_selesai', '>=', $tanggalMulai);
            });
    }
}
