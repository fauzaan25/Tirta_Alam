<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'payable_type',
        'payable_id',
        'metode',
        'jumlah',
        'tanggal_bayar',
        'bukti_pembayaran',
        'status',
        'catatan',
        'diverifikasi_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tanggal_bayar' => 'datetime',
        ];
    }

    /**
     * Label status pembayaran berbahasa Indonesia.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu Verifikasi',
            'diverifikasi' => 'Diverifikasi',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Label metode pembayaran berbahasa Indonesia.
     */
    public function getMetodeLabelAttribute(): string
    {
        return match ($this->metode) {
            'transfer_bank' => 'Transfer Bank',
            'qris' => 'QRIS',
            'tunai' => 'Tunai (Loket)',
            default => ucfirst((string) $this->metode),
        };
    }

    /**
     * Jenis transaksi terkait dalam Bahasa Indonesia (Tiket Masuk / Sewa Fasilitas).
     */
    public function getJenisTransaksiAttribute(): string
    {
        return match ($this->payable_type) {
            'tiket', PembelianTiket::class => 'Pembelian Tiket',
            'sewa', Penyewaan::class => 'Penyewaan Fasilitas',
            default => 'Transaksi',
        };
    }

    /**
     * Kode transaksi unik dari model terkait (kode_tiket / kode_sewa).
     */
    public function getKodeTransaksiAttribute(): string
    {
        if ($this->payable instanceof PembelianTiket) {
            return $this->payable->kode_tiket;
        }

        if ($this->payable instanceof Penyewaan) {
            return $this->payable->kode_sewa;
        }

        return '#' . $this->payable_id;
    }

    /**
     * Nama pembeli / penyewa dari transaksi terkait.
     */
    public function getNamaPelangganAttribute(): string
    {
        if ($this->payable instanceof PembelianTiket) {
            return $this->payable->nama_pembeli;
        }

        if ($this->payable instanceof Penyewaan) {
            return $this->payable->nama_penyewa;
        }

        return '-';
    }

    /**
     * Mengecek apakah file bukti pembayaran berupa PDF.
     */
    public function getIsPdfAttribute(): bool
    {
        return $this->bukti_pembayaran !== null
            && str_ends_with(strtolower($this->bukti_pembayaran), '.pdf');
    }

    /**
     * Relasi polimorfik ke PembelianTiket atau Penyewaan.
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Petugas kasir/admin yang memverifikasi pembayaran ini.
     */
    public function petugasVerifikasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    // ==========================================
    // Query Scopes
    // ==========================================

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeMetode(Builder $query, string $metode): Builder
    {
        return $query->where('metode', $metode);
    }

    /**
     * Query pembayaran untuk model transaksi tertentu yang toleran terhadap
     * baris lama ber-payable_type FQCN maupun alias morph map ("tiket"/"sewa").
     */
    public static function queryUntukPayable(PembelianTiket|Penyewaan $payable): Builder
    {
        $tipe = $payable instanceof PembelianTiket
            ? ['tiket', PembelianTiket::class]
            : ['sewa', Penyewaan::class];

        return static::query()
            ->whereIn('payable_type', $tipe)
            ->where('payable_id', $payable->getKey());
    }
}
