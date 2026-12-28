<?php

namespace App\Policies;

use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PenyewaanPolicy
{
    use HandlesAuthorization;

    /**
     * Admin, Owner, dan Kasir dapat melihat daftar seluruh penyewaan di dashboard.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner() || $user->isKasir();
    }

    /**
     * Admin, Owner, dan Kasir dapat melihat detail seluruh penyewaan;
     * Pengunjung hanya dapat melihat penyewaan miliknya sendiri.
     */
    public function view(User $user, Penyewaan $penyewaan): bool
    {
        if ($user->isAdmin() || $user->isOwner() || $user->isKasir()) {
            return true;
        }

        return $user->isPengunjung() && $penyewaan->user_id === $user->id;
    }

    /**
     * Hanya Pengunjung yang mengajukan penyewaan online atas akun sendiri.
     */
    public function createOnline(User $user): bool
    {
        return $user->isPengunjung();
    }

    /**
     * Hanya Admin dan Kasir yang dapat menginput penyewaan loket atas nama pengunjung langsung.
     */
    public function createLoket(User $user): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }

    /**
     * Hanya Admin dan Kasir yang dapat mengubah status penyewaan.
     */
    public function updateStatus(User $user, Penyewaan $penyewaan): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }

    /**
     * Hanya Admin yang boleh menghapus data penyewaan.
     */
    public function delete(User $user, Penyewaan $penyewaan): bool
    {
        return $user->isAdmin();
    }
}
