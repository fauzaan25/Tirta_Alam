<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judulLaporan }} - Taman Wisata Tirta Alam</title>
    <style>
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #10054D;
            margin: 0;
            padding: 0;
        }
        .kop {
            text-align: center;
            border-bottom: 2px solid #10054D;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .kop h1 { font-size: 16px; margin: 0; color: #10054D; }
        .kop p { font-size: 9px; margin: 3px 0 0; color: #787A91; }
        .title-block { text-align: center; margin-bottom: 12px; }
        .title-block h2 { font-size: 13px; margin: 0; text-transform: uppercase; }
        .title-block p { font-size: 9px; color: #787A91; margin: 3px 0 0; }
        table.kpi {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px;
        }
        table.kpi td {
            width: 33.33%;
            border: 1px solid #787A91;
            background: #EEEEEE;
            padding: 8px 10px;
        }
        .kpi-label { font-size: 8px; text-transform: uppercase; color: #787A91; font-weight: bold; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #10054D; margin-top: 3px; }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data th, table.data td {
            border: 1px solid #787A91;
            padding: 5px 6px;
            text-align: left;
            font-size: 9px;
        }
        table.data th {
            background: #EEEEEE;
            color: #10054D;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8px;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .empty { text-align: center !important; padding: 18px !important; color: #787A91; font-style: italic; }
        .footer-meta {
            margin-top: 18px;
            font-size: 9px;
            color: #787A91;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="kop">
        <h1>TAMAN WISATA TIRTA ALAM</h1>
        <p>Jl. Raya Sagalaherang, Kec. Sagalaherang, Kabupaten Subang, Jawa Barat 41282</p>
    <div class="title-block">
        <h2>{{ $judulLaporan }}</h2>
        <p>
            Periode:
            {{ $filters['tanggal_mulai'] ? \Carbon\Carbon::parse($filters['tanggal_mulai'])->format('d M Y') : 'Awal' }}
            s/d
            {{ $filters['tanggal_selesai'] ? \Carbon\Carbon::parse($filters['tanggal_selesai'])->format('d M Y') : 'Sekarang' }}
            @if ($tiketDipilih)
                | Tiket: {{ $tiketDipilih->nama_tiket }}
            @endif
            @if ($filters['status'])
                | Status: {{ ucfirst($filters['status']) }}
            @endif
        </p>
    </div>

    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-label">Total Pendapatan Terverifikasi</div>
                <div class="kpi-val">Rp{{ number_format((float) $ringkasan['total_pendapatan_terverifikasi'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Tiket Terjual</div>
                <div class="kpi-val">{{ number_format($ringkasan['total_tiket_terjual']) }} Tiket</div>
            </td>
            <td>
                <div class="kpi-label">Jumlah Penyewaan</div>
                <div class="kpi-val">{{ number_format($ringkasan['jumlah_penyewaan']) }} Transaksi</div>
            </td>
        </tr>
    </table>

    @include('laporan.partials.tabel-print')

    <div class="footer-meta">
        Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB oleh {{ Auth::user()->nama }} ({{ ucfirst(Auth::user()->role) }})
    </div>
</body>
</html>
