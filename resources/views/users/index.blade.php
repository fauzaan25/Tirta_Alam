<x-dashboard-layout>
    <x-slot:header>
        Kelola Data Pengguna
    </x-slot>

    <!-- Header & Action -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-primary-dark">Daftar Pengguna Sistem</h2>
            <p class="text-xs text-muted mt-1">Kelola data seluruh akun (Admin, Owner, Kasir, dan Pengunjung).</p>
        </div>

        @if (Auth::user()->isAdmin())
            <a href="{{ route('users.create') }}" class="inline-flex items-center px-4 py-2.5 bg-primary hover:bg-primary-dark text-white font-semibold text-xs rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Tambah Pengguna Baru
            </a>
        @else
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                Mode Pantau (Read-Only)
            </span>
        @endif
    </div>

    <!-- Filter & Pencarian -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-muted/30 shadow-xs">
        <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6 lg:col-span-7">
                <label for="search" class="sr-only">Cari Pengguna</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-muted">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cari berdasarkan nama, email, atau no. telepon..." class="block w-full pl-9 pr-3 py-2 border border-muted/40 rounded-lg text-xs text-primary-dark placeholder-muted focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                </div>
            </div>

            <div class="sm:col-span-3 lg:col-span-3">
                <select name="role" class="block w-full py-2 px-3 border border-muted/40 rounded-lg text-xs text-primary-dark focus:outline-none focus:ring-1 focus:ring-primary/25 focus:border-primary">
                    <option value="">-- Semua Role --</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="owner" {{ request('role') === 'owner' ? 'selected' : '' }}>Owner</option>
                    <option value="kasir" {{ request('role') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                    <option value="pengunjung" {{ request('role') === 'pengunjung' ? 'selected' : '' }}>Pengunjung</option>
                </select>
            </div>

            <div class="sm:col-span-3 lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-primary hover:bg-primary-dark text-white font-medium text-xs rounded-lg transition shadow-xs text-center">
                    Cari
                </button>
                @if (request()->hasAny(['search', 'role']))
                    <a href="{{ route('users.index') }}" class="py-2 px-3 bg-canvas hover:bg-canvas text-primary-dark font-medium text-xs rounded-lg transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Data Pengguna -->
    <div class="bg-white rounded-xl border border-muted/30 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
                <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
                    <tr>
                        <th scope="col" class="px-5 py-3 w-12 text-center">No</th>
                        <th scope="col" class="px-5 py-3">Nama Pengguna</th>
                        <th scope="col" class="px-5 py-3">Email</th>
                        <th scope="col" class="px-5 py-3">No. Telepon</th>
                        <th scope="col" class="px-5 py-3">Role</th>
                        <th scope="col" class="px-5 py-3">Terdaftar</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-muted/20 text-primary-dark">
                    @forelse ($users as $index => $u)
                        <tr class="hover:bg-canvas transition">
                            <td class="px-5 py-4 text-center text-muted font-medium">
                                {{ $users->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-4 font-semibold text-primary-dark">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-canvas text-primary-dark font-bold flex items-center justify-center text-[10px] uppercase">
                                        {{ substr($u->nama, 0, 2) }}
                                    </div>
                                    <span>{{ $u->nama }}</span>
                                    @if ($u->id === Auth::id())
                                        <span class="text-[10px] bg-canvas text-primary border border-muted/30 rounded px-1.5 py-0.5">Anda</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-muted">
                                {{ $u->email }}
                            </td>
                            <td class="px-5 py-4 text-muted">
                                {{ $u->no_telepon ?: '-' }}
                            </td>
                            <td class="px-5 py-4">
                                @if ($u->role === 'admin')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary">
                                        Admin
                                    </span>
                                @elseif ($u->role === 'owner')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                                        Owner
                                    </span>
                                @elseif ($u->role === 'kasir')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-purple-100 text-purple-800">
                                        Kasir
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary">
                                        Pengunjung
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-muted">
                                {{ $u->created_at ? $u->created_at->format('d M Y') : '-' }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if (Auth::user()->isAdmin())
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('users.edit', $u) }}" class="px-2.5 py-1.5 rounded-md bg-canvas text-primary hover:bg-canvas font-medium transition text-xs">
                                            Ubah
                                        </a>

                                        @if ($u->id !== Auth::id())
                                            <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna {{ $u->nama }}?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-md bg-red-50 text-red-700 hover:bg-red-100 font-medium transition text-xs">
                                                    Hapus
                                                </button>
                                            </form>
                                        @else
                                            <span class="px-2 py-1 text-[11px] text-muted italic">
                                                Terkunci
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-muted italic">Hanya Lihat</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-muted">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-8 h-8 text-muted mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                    </svg>
                                    <p class="font-medium text-primary-dark">Tidak ada pengguna ditemukan</p>
                                    <p class="text-xs text-muted mt-1">Coba sesuaikan kata kunci atau filter role pencarian Anda.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-muted/20 bg-canvas">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</x-dashboard-layout>
