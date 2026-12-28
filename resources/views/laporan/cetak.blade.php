<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak {{ $judulLaporan }} - Taman Wisata Tirta Alam</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #EEEEEE;
            color: #10054D;
            margin: 0;
            padding: 24px 16px;
        }
        .toolbar {
            max-width: 1024px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-back { background: #fff; color: #151F62; border-color: #787A91; }
        .btn-print { background: #151F62; color: #fff; }
        .sheet {
            max-width: 1024px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #787A91;
            border-radius: 12px;
            padding: 28px 32px;
            box-shadow: 0 4px 14px rgba(16, 5, 77, 0.08);
        }
        .kop {
            text-align: center;
            border-bottom: 2px solid #10054D;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .kop h1 { font-size: 20px; margin: 0; color: #10054D; letter-spacing: 0.03em; }
        .kop p { font-size: 12px; margin: 4px 0 0; color: #787A91; }
        .title-block { text-align: center; margin-bottom: 18px; }
        .title-block h2 { font-size: 16px; margin: 0; text-transform: uppercase; }
        .title-block p { font-size: 12px; color: #787A91; margin: 4px 0 0; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 18px;
        }
        .kpi-box {
            border: 1px solid #787A91;
            border-radius: 8px;
            padding: 10px 14px;
            background: #EEEEEE;
        }
        .kpi-box span { display: block; font-size: 10px; text-transform: uppercase; color: #787A91; font-weight: 700; }
        .kpi-box strong { display: block; font-size: 16px; color: #10054D; margin-top: 4px; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        th, td {
            border: 1px solid #787A91;
            padding: 7px 8px;
            text-align: left;
        }
        th { background: #EEEEEE; color: #10054D; font-weight: 700; text-transform: uppercase; font-size: 10px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .empty { text-align: center; padding: 24px; color: #787A91; font-style: italic; }
        .ttd {
            margin-top: 28px;
            display: flex;
            justify-content: flex-end;
            font-size: 12px;
        }
        .ttd-box { text-align: center; width: 220px; }
        .ttd-space { height: 56px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: none; box-shadow: none; max-width: 100%; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('laporan.index', array_filter($filters)) }}" class="btn btn-back">&larr; Kembali ke Laporan</a>
        <button type="button" onclick="window.print()" class="btn btn-print">Cetak Laporan</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <h1>TAMAN WISATA TIRTA ALAM</h1>
            <p>Jl. Raya Sagalaherang, Kec. Sagalaherang, Kabupaten Subang, Jawa Barat 41282</p>            <p>Sistem Informasi Pengelolaan Operasional Berbasis Web</p>
        </div>

        <div class="title-block">
            <h2>{{ $judulLaporan }}</h2>
            <p>
                Periode:
                {{ $filters['tanggal_mulai'] ? \Carbon\Carbon::parse($filters['tanggal_mulai'])->format('d M Y') : 'Awal' }}
                s/d
                {{ $filters['tanggal_selesai'] ? \Carbon\Carbon::parse($filters['tanggal_selesai'])->format('d M Y') : 'Sekarang' }}
                @if ($tiketDipilih)
                    &bull; Tiket: {{ $tiketDipilih->nama_tiket }}
                @endif
                @if ($filters['status'])
                    &bull; Status: {{ ucfirst($filters['status']) }}
                @endif
            </p>
        </div>

        <div class="kpi-grid">
            <div class="kpi-box">
                <span>Total Pendapatan Terverifikasi</span>
                <strong>Rp{{ number_format((float) $ringkasan['total_pendapatan_terverifikasi'], 0, ',', '.') }}</strong>
            </div>
            <div class="kpi-box">
                <span>Total Tiket Terjual</span>
                <strong>{{ number_format($ringkasan['total_tiket_terjual']) }} Tiket</strong>
            </div>
            <div class="kpi-box">
                <span>Jumlah Penyewaan</span>
                <strong>{{ number_format($ringkasan['jumlah_penyewaan']) }} Transaksi</strong>
            </div>
        </div>

        @include('laporan.partials.tabel-print')

        <div class="ttd">
            <div class="ttd-box">
                <div>Sagalaherang, {{ now()->format('d F Y') }}</div>
                <div>Dicetak oleh ({{ ucfirst(Auth::user()->role) }}),</div>
                <div class="ttd-space"></div>
                <div><strong>{{ Auth::user()->nama }}</strong></div>
            </div>
        </div>
    </div>
</body>
</html>
