<?php

namespace App\Policies;

use App\Models\PembelianTiket;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PembelianTiketPolicy
{
    use HandlesAuthorization;

    /**
     * Admin, Owner, dan Kasir dapat melihat daftar seluruh pembelian tiket di dashboard.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner() || $user->isKasir();
    }

    /**
     * Admin, Owner, dan Kasir dapat melihat detail semua transaksi;
     * Pengunjung hanya dapat melihat e-tiket miliknya sendiri.
     */
    public function view(User $user, PembelianTiket $pembelianTiket): bool
    {
        if ($user->isAdmin() || $user->isOwner() || $user->isKasir()) {
            return true;
        }

        return $user->isPengunjung() && $pembelianTiket->user_id === $user->id;
    }

    /**
     * Hanya Pengunjung yang melakukan pembelian tiket online atas akun sendiri.
     */
    public function createOnline(User $user): bool
    {
        return $user->isPengunjung();
    }

    /**
     * Hanya Admin dan Kasir yang dapat menginput transaksi loket (walk-in).
     */
    public function createLoket(User $user): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }

    /**
     * Hanya Admin dan Kasir yang dapat memverifikasi dan mengubah status pembelian tiket.
     */
    public function updateStatus(User $user, PembelianTiket $pembelianTiket): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }

    /**
     * Hanya Admin dan Kasir yang dapat mencetak struk/tiket loket dari panel operasional.
     */
    public function printReceipt(User $user, PembelianTiket $pembelianTiket): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }

    /**
     * Hanya Admin yang boleh menghapus data pembelian tiket.
     */
    public function delete(User $user, PembelianTiket $pembelianTiket): bool
    {
        return $user->isAdmin();
    }
}
