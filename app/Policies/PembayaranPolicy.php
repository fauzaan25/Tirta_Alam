<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PembayaranPolicy
{
    use HandlesAuthorization;

    /**
     * Admin, Owner, dan Kasir dapat melihat daftar seluruh pembayaran di dashboard.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner() || $user->isKasir();
    }

    /**
     * Admin, Owner, dan Kasir dapat melihat detail & bukti semua pembayaran;
     * Pengunjung hanya dapat melihat pembayaran milik transaksinya sendiri.
     */
    public function view(User $user, Pembayaran $pembayaran): bool
    {
        if ($user->isAdmin() || $user->isOwner() || $user->isKasir()) {
            return true;
        }

        if ($user->isPengunjung()) {
            $payable = $pembayaran->payable;
            if ($payable instanceof PembelianTiket || $payable instanceof Penyewaan) {
                return $payable->user_id === $user->id;
            }
        }

        return false;
    }

    /**
     * Hanya Pengunjung yang mengunggah bukti pembayaran untuk pesanannya sendiri.
     */
    public function createOnline(User $user): bool
    {
        return $user->isPengunjung();
    }

    /**
     * Hanya Admin dan Kasir yang dapat mencatat pembayaran tunai langsung.
     */
    public function createTunai(User $user): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }

    /**
     * Hanya Admin dan Kasir yang dapat memverifikasi atau menolak pembayaran.
     */
    public function verify(User $user, Pembayaran $pembayaran): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }

    /**
     * Hanya Admin yang dapat menghapus data pembayaran berstatus menunggu/ditolak.
     * Pembayaran diverifikasi tidak boleh dihapus secara mandiri.
     */
    public function delete(User $user, Pembayaran $pembayaran): bool
    {
        return $user->isAdmin() && $pembayaran->status !== 'diverifikasi';
    }
}
