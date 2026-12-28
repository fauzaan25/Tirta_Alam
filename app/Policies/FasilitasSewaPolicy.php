<?php

namespace App\Policies;

use App\Models\FasilitasSewa;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class FasilitasSewaPolicy
{
    use HandlesAuthorization;

    /**
     * Admin, Owner, dan Kasir dapat melihat daftar aula & penginapan di dashboard.
     * (Pengunjung dan tamu melihat daftar & detail lewat halaman publik).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner() || $user->isKasir();
    }

    /**
     * Semua pengguna yang login dapat melihat detail aula & penginapan.
     */
    public function view(User $user, FasilitasSewa $fasilitasSewa): bool
    {
        return true;
    }

    /**
     * Hanya Admin yang dapat menambahkan data aula atau penginapan baru.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya Admin yang dapat mengubah data aula atau penginapan.
     */
    public function update(User $user, FasilitasSewa $fasilitasSewa): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya Admin yang dapat menghapus data aula atau penginapan,
     * dan tidak boleh dihapus jika sudah pernah memiliki riwayat penyewaan.
     */
    public function delete(User $user, FasilitasSewa $fasilitasSewa): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        return ! Penyewaan::where('fasilitas_sewa_id', $fasilitasSewa->id)->exists();
    }
}
