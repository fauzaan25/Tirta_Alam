<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna dengan pencarian dan paginasi.
     * Hak akses: Admin dan Owner (Owner hanya melihat).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query();

        // Fitur Pencarian berdasarkan Nama, Email, atau No. Telepon
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('no_telepon', 'like', "%{$search}%");
            });
        }

        // Fitur Filter berdasarkan Role
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        return view('users.index', compact('users'));
    }

    /**
     * Menampilkan form penambahan pengguna baru.
     * Hak akses: Khusus Admin.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create');
    }

    /**
     * Menyimpan data pengguna baru ke database.
     * Hak akses: Khusus Admin.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        User::create([
            'nama' => $request->nama,
            'email' => $request->email,
            'no_telepon' => $request->no_telepon,
            'role' => $request->role,
            'password' => Hash::make($request->password),
            'email_verified_at' => now(),
        ]);

        return redirect()->route('users.index')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit pengguna.
     * Hak akses: Khusus Admin.
     */
    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', compact('user'));
    }

    /**
     * Memperbarui data pengguna di database.
     * Hak akses: Khusus Admin.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = [
            'nama' => $request->nama,
            'email' => $request->email,
            'no_telepon' => $request->no_telepon,
            'role' => $request->role,
        ];

        // Jika password diisi, hash password baru; jika kosong, pertahankan password lama
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Data pengguna "' . $user->nama . '" berhasil diperbarui.');
    }

    /**
     * Menghapus data pengguna dari database.
     * Hak akses: Khusus Admin (tidak boleh menghapus akun sendiri).
     */
    public function destroy(User $user): RedirectResponse
    {
        // Cegah Admin menghapus akunnya sendiri
        if ($user->id === Auth::id()) {
            return redirect()->route('users.index')->with('error', 'Aksi ditolak: Anda tidak dapat menghapus akun Anda sendiri!');
        }

        Gate::authorize('delete', $user);

        $nama = $user->nama;
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna "' . $nama . '" berhasil dihapus.');
    }
}

