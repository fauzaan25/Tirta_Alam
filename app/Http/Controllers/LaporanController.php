<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\Tiket;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService
    ) {}

    /**
     * Menampilkan halaman Laporan dengan pilihan jenis laporan dan filter.
     * Hak akses: Admin, Owner, dan Kasir (Owner tidak melihat tombol cetak/ekspor).
     */
    public function index(Request $request): View
    {
        $filters = $this->laporanService->normalisasiFilter($request->all());
        $ringkasan = $this->laporanService->getRingkasan($filters);
        $data = $this->laporanService->getDataLaporan($filters);
        $jenisList = LaporanService::JENIS_LIST;
        $statusList = $this->laporanService->opsiStatus($filters['jenis']);
        $tiketList = Tiket::orderBy('nama_tiket')->get();

        return view('laporan.index', compact(
            'filters',
            'ringkasan',
            'data',
            'jenisList',
            'statusList',
            'tiketList'
        ));
    }

    /**
     * Menampilkan pratinjau cetak laporan yang rapi (print-friendly).
     * Hak akses: Khusus Admin dan Kasir (Owner diblokir di middleware dan server).
     */
    public function cetak(Request $request): View
    {
        $this->pastikanBolehCetakAtauEkspor();

        $filters = $this->laporanService->normalisasiFilter($request->all());
        $ringkasan = $this->laporanService->getRingkasan($filters);
        $data = $this->laporanService->getDataLaporan($filters);
        $judulLaporan = LaporanService::JENIS_LIST[$filters['jenis']] ?? 'Laporan';
        $tiketDipilih = $filters['tiket_id'] ? Tiket::find($filters['tiket_id']) : null;

        return view('laporan.cetak', compact(
            'filters',
            'ringkasan',
            'data',
            'judulLaporan',
            'tiketDipilih'
        ));
    }

    /**
     * Mengekspor laporan sesuai filter aktif ke format PDF menggunakan barryvdh/laravel-dompdf.
     * Hak akses: Khusus Admin dan Kasir (Owner diblokir di middleware dan server).
     */
    public function exportPdf(Request $request): Response
    {
        $this->pastikanBolehCetakAtauEkspor();

        $filters = $this->laporanService->normalisasiFilter($request->all());
        $ringkasan = $this->laporanService->getRingkasan($filters);
        $data = $this->laporanService->getDataLaporan($filters);
        $judulLaporan = LaporanService::JENIS_LIST[$filters['jenis']] ?? 'Laporan';
        $tiketDipilih = $filters['tiket_id'] ? Tiket::find($filters['tiket_id']) : null;

        $namaFile = 'laporan-' . str_replace('_', '-', $filters['jenis']) . '-' . now()->format('Ymd-His') . '.pdf';

        return Pdf::loadView('laporan.pdf', compact(
            'filters',
            'ringkasan',
            'data',
            'judulLaporan',
            'tiketDipilih'
        ))
            ->setPaper('a4', 'landscape')
            ->download($namaFile);
    }

    /**
     * Mengekspor laporan sesuai filter aktif ke format Excel (.xlsx) menggunakan maatwebsite/excel.
     * Hak akses: Khusus Admin dan Kasir (Owner diblokir di middleware dan server).
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $this->pastikanBolehCetakAtauEkspor();

        $filters = $this->laporanService->normalisasiFilter($request->all());
        $ekspor = $this->laporanService->getDataUntukEkspor($filters);

        $namaFile = 'laporan-' . str_replace('_', '-', $filters['jenis']) . '-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(
            new LaporanExport($ekspor['headings'], $ekspor['rows'], $ekspor['judul']),
            $namaFile
        );
    }

    /**
     * Pengaman tambahan di sisi server agar Owner tidak dapat mencetak atau mengekspor laporan.
     */
    private function pastikanBolehCetakAtauEkspor(): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && ! $user->isKasir())) {
            abort(403, 'Akses ditolak: Hanya Admin dan Kasir yang diizinkan mencetak atau mengekspor laporan.');
        }
    }
}
