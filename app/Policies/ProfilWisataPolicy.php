<?php

namespace App\Policies;

use App\Models\ProfilWisata;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProfilWisataPolicy
{
    use HandlesAuthorization;

    /**
     * Admin, Owner, dan Kasir dapat melihat daftar profil wisata di dashboard.
     * (Pengunjung dan tamu melihat lewat halaman publik).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner() || $user->isKasir();
    }

    /**
     * Semua pengguna yang login dapat melihat detail profil wisata.
     */
    public function view(User $user, ProfilWisata $profilWisata): bool
    {
        return true;
    }

    /**
     * Hanya Admin yang dapat membuat konten profil wisata baru.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya Admin yang dapat mengubah konten profil wisata.
     */
    public function update(User $user, ProfilWisata $profilWisata): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya Admin yang dapat menghapus konten profil wisata.
     */
    public function delete(User $user, ProfilWisata $profilWisata): bool
    {
        return $user->isAdmin();
    }
}
