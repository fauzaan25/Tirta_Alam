<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService
    ) {}

    /**
     * Menampilkan dashboard operasional sesuai peran (Admin, Owner, Kasir)
     * lengkap dengan grafik pengunjung per bulan dan pendapatan per bulan (Chart.js).
     */
    public function index(Request $request): View
    {
        $tahun = $request->filled('tahun') && is_numeric($request->tahun)
            ? (int) $request->tahun
            : (int) now()->year;

        $statistikBulanan = $this->laporanService->getStatistikBulanan($tahun);
        $kpi = $this->laporanService->getKpiDashboard($request->user());

        return view('dashboard', compact('statistikBulanan', 'kpi'));
    }
}
