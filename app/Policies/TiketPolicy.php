<?php

namespace App\Policies;

use App\Models\PembelianTiket;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TiketPolicy
{
    use HandlesAuthorization;

    /**
     * Admin, Owner, dan Kasir dapat melihat daftar master tiket di dashboard.
     * (Pengunjung dan tamu melihat daftar tiket aktif di halaman publik).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner() || $user->isKasir();
    }

    /**
     * Semua pengguna yang login dapat melihat detail tiket.
     */
    public function view(User $user, Tiket $tiket): bool
    {
        return true;
    }

    /**
     * Hanya Admin yang dapat menambah jenis tiket baru.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya Admin yang dapat mengubah atau mengaktifkan/menonaktifkan tiket.
     */
    public function update(User $user, Tiket $tiket): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya Admin yang dapat menghapus tiket,
     * dan tiket tidak boleh dihapus jika sudah pernah digunakan dalam transaksi pembelian.
     */
    public function delete(User $user, Tiket $tiket): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        return ! PembelianTiket::where('tiket_id', $tiket->id)->exists();
    }
}
