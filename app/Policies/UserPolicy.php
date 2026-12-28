<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Menentukan apakah user boleh melihat daftar pengguna.
     * Hanya Admin dan Owner yang diperbolehkan.
     */
    public function viewAny(User $authUser): bool
    {
        return $authUser->isAdmin() || $authUser->isOwner();
    }

    /**
     * Menentukan apakah user boleh melihat profil pengguna tertentu.
     */
    public function view(User $authUser, User $model): bool
    {
        return $authUser->isAdmin() || $authUser->isOwner() || $authUser->id === $model->id;
    }

    /**
     * Menentukan apakah user boleh membuat akun pengguna baru.
     * Hanya Admin yang memiliki wewenang ini.
     */
    public function create(User $authUser): bool
    {
        return $authUser->isAdmin();
    }

    /**
     * Menentukan apakah user boleh mengubah data pengguna.
     * Hanya Admin (atau pengguna itu sendiri di halaman profilnya).
     */
    public function update(User $authUser, User $model): bool
    {
        return $authUser->isAdmin() || $authUser->id === $model->id;
    }

    /**
     * Menentukan apakah user boleh menghapus data pengguna.
     * Hanya Admin yang boleh, dan Admin tidak boleh menghapus akunnya sendiri
     * maupun akun admin terakhir yang tersisa.
     */
    public function delete(User $authUser, User $model): bool
    {
        return $authUser->isAdmin()
            && $authUser->id !== $model->id
            && ! $model->isLastAdmin();
    }
}
