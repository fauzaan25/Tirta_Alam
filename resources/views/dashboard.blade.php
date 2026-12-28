<x-dashboard-layout>
    <x-slot:header>
        @if (Auth::user()->isAdmin())
            Dashboard Administrator
        @elseif (Auth::user()->isOwner())
            Dashboard Owner (Monitoring Eksekutif)
        @elseif (Auth::user()->isKasir())
            Dashboard Kasir dan Loket
        @else
            Dashboard Operasional
        @endif
    </x-slot>

    <!-- Welcome Greeting Banner -->
    <div class="mb-8 bg-white rounded-2xl p-6 sm:p-8 shadow-xs border border-muted/30">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-canvas text-primary uppercase tracking-wide mb-2">
                    Role: {{ Auth::user()->role }}
                </span>
                <h2 class="text-2xl font-extrabold text-primary-dark tracking-tight">
                    Selamat Datang, {{ Auth::user()->nama }}!
                </h2>
                <p class="text-sm text-muted mt-1">
                    @if (Auth::user()->isAdmin())
                        Anda memiliki hak akses penuh untuk mengelola pengguna, data master wisata, operasional tiket, penyewaan, serta rekapitulasi laporan.
                    @elseif (Auth::user()->isOwner())
                        Anda memiliki akses pemantauan (Read-Only) terhadap ringkasan statistik kunjungan, penyewaan fasilitas, pembayaran, dan laporan operasional.
                    @elseif (Auth::user()->isKasir())
                        Anda bertugas melayani transaksi loket langsung (walk-in), validasi tiket, reservasi atas nama pengunjung, serta verifikasi bukti pembayaran transfer.
                    @endif
                </p>
            </div>
            <div class="text-xs text-muted bg-canvas px-4 py-2 rounded-lg border border-muted/20 shrink-0">
                <span class="block font-medium text-muted">Sagalaherang, Subang</span>
                <span>{{ date('d F Y') }}</span>
            </div>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- TAMPILAN DASHBOARD PER ROLE -->
    <!-- ================================================================= -->

    @if (Auth::user()->isAdmin())
        <!-- DASHBOARD ADMIN -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <!-- Kartu 1: Pengguna -->
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted uppercase tracking-wider">Total Pengguna</p>
                        <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\User::count() }}</p>
                        <p class="text-xs text-muted mt-1">Admin, Owner, Kasir, Pengunjung</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-canvas text-primary flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Kartu 2: Tiket Masuk -->
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted uppercase tracking-wider">Master Jenis Tiket</p>
                        <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\Tiket::where('aktif', true)->count() }}</p>
                        <p class="text-xs text-muted mt-1">Rp20.000 / orang (aktif)</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-canvas text-primary flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Kartu 3: Aula & Penginapan -->
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted uppercase tracking-wider">Fasilitas Sewa</p>
                        <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\FasilitasSewa::count() }}</p>
                        <p class="text-xs text-muted mt-1">2 Aula & 3 Penginapan</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-canvas text-primary flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Kartu 4: Profil Wisata -->
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted uppercase tracking-wider">Data Profil & Wahana</p>
                        <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\ProfilWisata::count() }}</p>
                        <p class="text-xs text-muted mt-1">4 Kolam + 8 Wahana Utama</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-canvas text-primary flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

    @elseif (Auth::user()->isOwner())
        <!-- DASHBOARD OWNER (READ-ONLY) -->
        <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm flex items-start gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <strong class="font-semibold">Peran Pemilik (Owner) - Mode Pantau:</strong>
                <p class="text-xs text-amber-800 mt-0.5">Sesuai aturan hak akses, Owner memiliki akses penuh untuk melihat seluruh data transaksi, penyewaan, dan laporan secara read-only tanpa tombol aksi modifikasi, cetak, atau ekspor data.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Estimasi Kunjungan</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\PembelianTiket::where('status', 'terverifikasi')->sum('jumlah') }} Orang</p>
                <p class="text-xs text-muted mt-1">Berdasarkan tiket terverifikasi</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Total Pendapatan Tiket</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">Rp{{ number_format(\App\Models\PembelianTiket::where('status', 'terverifikasi')->sum('total_harga'), 0, ',', '.') }}</p>
                <p class="text-xs text-muted mt-1">Transaksi lunas</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Penyewaan Aktif</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\Penyewaan::where('status', 'terkonfirmasi')->count() }}</p>
                <p class="text-xs text-muted mt-1">Aula & Penginapan</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Pembayaran Menunggu</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\Pembayaran::where('status', 'menunggu')->count() }}</p>
                <p class="text-xs text-muted mt-1">Perlu verifikasi kasir</p>
            </div>
        </div>

    @elseif (Auth::user()->isKasir())
        <!-- DASHBOARD KASIR -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Tiket Reguler</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">Rp20.000</p>
                <p class="text-xs text-muted mt-1">Harga loket per orang</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Verifikasi Pembayaran</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\Pembayaran::where('status', 'menunggu')->count() }}</p>
                <p class="text-xs text-muted mt-1">Menunggu ditinjau</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Transaksi Loket Hari Ini</p>
                <p class="text-2xl font-bold text-primary-dark mt-1">{{ \App\Models\PembelianTiket::whereDate('created_at', today())->where('sumber', 'loket')->count() }}</p>
                <p class="text-xs text-muted mt-1">Walk-in tanpa akun</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-xs border border-muted/30">
                <p class="text-xs font-medium text-muted uppercase tracking-wider">Jam Layanan Loket</p>
                <p class="text-xl font-bold text-primary-dark mt-1">08.00 - 16.30</p>
                <p class="text-xs text-muted mt-1">Waktu Indonesia Barat</p>
            </div>
        </div>
    @endif

    <!-- Grafik Operasional Bulanan (Chart.js) - Tampil untuk Admin, Owner, dan Kasir -->
    @if (isset($statistikBulanan))
        <div class="mb-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Grafik 1: Pengunjung per Bulan -->
            <div class="bg-white rounded-2xl p-6 border border-muted/30 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-primary-dark">Grafik Pengunjung per Bulan</h3>
                        <p class="text-xs text-muted">Jumlah tiket terverifikasi/selesai tahun {{ $statistikBulanan['tahun'] }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-canvas text-primary border border-muted/30">
                        Tahun {{ $statistikBulanan['tahun'] }}
                    </span>
                </div>
                <div class="relative h-64">
                    <canvas id="chartPengunjung"></canvas>
                </div>
            </div>

            <!-- Grafik 2: Pendapatan per Bulan -->
            <div class="bg-white rounded-2xl p-6 border border-muted/30 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-primary-dark">Grafik Pendapatan per Bulan</h3>
                        <p class="text-xs text-muted">Akumulasi tiket &amp; penyewaan terverifikasi tahun {{ $statistikBulanan['tahun'] }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-canvas text-primary border border-muted/30">
                        Rupiah (Rp)
                    </span>
                </div>
                <div class="relative h-64">
                    <canvas id="chartPendapatan"></canvas>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof window.Chart === 'undefined') {
                    return;
                }

                const labels = @json($statistikBulanan['labels']);
                const dataPengunjung = @json($statistikBulanan['pengunjung']);
                const dataPendapatan = @json($statistikBulanan['pendapatan']);

                const ctxPengunjung = document.getElementById('chartPengunjung');
                if (ctxPengunjung) {
                    new window.Chart(ctxPengunjung, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Jumlah Pengunjung (Orang)',
                                data: dataPengunjung,
                                backgroundColor: 'rgba(21, 31, 98, 0.85)',
                                borderColor: 'rgb(16, 5, 77)',
                                borderWidth: 1,
                                borderRadius: 6,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 }
                                }
                            }
                        }
                    });
                }

                const ctxPendapatan = document.getElementById('chartPendapatan');
                if (ctxPendapatan) {
                    new window.Chart(ctxPendapatan, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Pendapatan (Rp)',
                                data: dataPendapatan,
                                borderColor: 'rgb(21, 31, 98)',
                                backgroundColor: 'rgba(16, 5, 77, 0.12)',
                                fill: true,
                                tension: 0.3,
                                pointRadius: 4,
                                pointBackgroundColor: 'rgb(16, 5, 77)',
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: function (ctx) {
                                            return 'Rp' + new Intl.NumberFormat('id-ID').format(ctx.parsed.y || 0);
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: function (value) {
                                            return 'Rp' + new Intl.NumberFormat('id-ID').format(value);
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
            });
        </script>
    @endif
</x-dashboard-layout>