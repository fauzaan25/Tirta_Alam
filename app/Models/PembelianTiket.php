<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\UniqueConstraintViolationException;

class PembelianTiket extends Model
{
    use HasFactory;

    /**
     * Peta transisi status manual yang diizinkan.
     * Status "terverifikasi" hanya boleh dicapai melalui PembayaranService.
     *
     * @var array<string, array<int, string>>
     */
    public const STATUS_TRANSITIONS = [
        'menunggu' => ['dibatalkan'],
        'terverifikasi' => ['selesai', 'dibatalkan'],
        'selesai' => [],
        'dibatalkan' => [],
    ];

    /**
     * Label seluruh status untuk filter dan tampilan.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'terverifikasi' => 'Terverifikasi / Lunas',
        'selesai' => 'Selesai / Terpakai',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $table = 'pembelian_tiket';

    protected $fillable = [
        'kode_tiket',
        'user_id',
        'nama_pembeli',
        'tiket_id',
        'jumlah',
        'total_harga',
        'tanggal_kunjungan',
        'sumber',
        'status',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'total_harga' => 'decimal:2',
            'tanggal_kunjungan' => 'date',
        ];
    }

    /**
     * Menghasilkan kode e-tiket unik dengan format TA-YYYYMMDD-XXXX.
     */
    public static function generateKodeTiket(): string
    {
        $prefix = 'TA-' . now()->format('Ymd') . '-';

        $lastKode = static::where('kode_tiket', 'like', $prefix . '%')
            ->orderByDesc('kode_tiket')
            ->value('kode_tiket');

        $nextNumber = $lastKode ? ((int) substr($lastKode, -4)) + 1 : 1;

        do {
            $kode = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (static::where('kode_tiket', $kode)->exists());

        return $kode;
    }

    /**
     * Mengecek apakah perubahan status manual dari $statusLama ke $statusBaru diizinkan.
     */
    public static function transisiDiizinkan(?string $statusLama, string $statusBaru): bool
    {
        return in_array($statusBaru, self::STATUS_TRANSITIONS[$statusLama] ?? [], true);
    }

    /**
     * Daftar opsi status (status saat ini + target transisi yang diizinkan).
     *
     * @return array<string, string>
     */
    public static function opsiStatusUntuk(?string $statusSaatIni): array
    {
        $keys = array_values(array_unique(array_merge(
            [$statusSaatIni],
            self::STATUS_TRANSITIONS[$statusSaatIni] ?? []
        )));

        $opsi = [];
        foreach ($keys as $key) {
            if ($key !== null && isset(self::STATUS_LABELS[$key])) {
                $opsi[$key] = self::STATUS_LABELS[$key];
            }
        }

        return $opsi;
    }

    /**
     * Menjalankan pembuatan transaksi dengan retry bila terkena bentrok kode unik.
     * Jalankan di luar closure DB::transaction agar setiap percobaan memakai transaksi baru.
     *
     * @template T
     *
     * @param  callable(): T  $buat
     * @return T
     */
    public static function buatDenganKodeUnik(callable $buat, int $percobaan = 5): mixed
    {
        $sisaPercobaan = max(1, $percobaan);

        while (true) {
            try {
                return $buat();
            } catch (UniqueConstraintViolationException $e) {
                $sisaPercobaan--;
                if ($sisaPercobaan <= 0) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Label status berbahasa Indonesia untuk tampilan UI.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu',
            'terverifikasi' => 'Terverifikasi / Lunas',
            'selesai' => 'Selesai / Terpakai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * User akun pengunjung (jika pemesanan online). Nullable untuk walk-in loket.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Petugas loket/kasir yang membuat transaksi ini (jika walk-in).
     */
    public function petugasKasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * Master jenis tiket yang dibeli.
     */
    public function tiket(): BelongsTo
    {
        return $this->belongsTo(Tiket::class, 'tiket_id');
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

    public function scopePeriode(Builder $query, string $tanggalMulai, string $tanggalSelesai): Builder
    {
        return $query->whereBetween('tanggal_kunjungan', [$tanggalMulai, $tanggalSelesai]);
    }
}
