<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk Tiket {{ $pembelianTiket->kode_tiket }} - Taman Wisata Tirta Alam</title>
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
            max-width: 380px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }
        .btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-back { background: #fff; color: #151F62; border-color: #787A91; }
        .btn-print { background: #151F62; color: #fff; }
        .receipt {
            max-width: 380px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #787A91;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(16, 5, 77, 0.08);
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #787A91;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .header h1 { font-size: 17px; margin: 0; color: #10054D; }
        .header p { font-size: 11px; margin: 3px 0 0; color: #787A91; }
        .kode-box {
            text-align: center;
            background: #EEEEEE;
            border: 1px dashed #10054D;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 14px;
        }
        .kode-box span { display: block; font-size: 10px; text-transform: uppercase; color: #10054D; letter-spacing: 0.08em; }
        .kode-box strong { display: block; font-family: monospace; font-size: 20px; letter-spacing: 0.08em; color: #10054D; margin-top: 2px; }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            padding: 5px 0;
        }
        .row .label { color: #787A91; }
        .row .val { font-weight: 600; text-align: right; color: #10054D; }
        .divider { border-top: 1px dashed #787A91; margin: 10px 0; }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 15px;
            font-weight: 800;
            color: #10054D;
            padding: 6px 0;
        }
        .footer {
            text-align: center;
            border-top: 1px dashed #787A91;
            margin-top: 14px;
            padding-top: 10px;
            font-size: 11px;
            color: #787A91;
            line-height: 1.5;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .receipt { border: none; box-shadow: none; max-width: 100%; border-radius: 0; padding: 8px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('pembelian-tiket.show', $pembelianTiket) }}" class="btn btn-back">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-print">Cetak Struk</button>
    </div>

    <div class="receipt">
        <div class="header">
            <h1>TAMAN WISATA TIRTA ALAM</h1>
            <p>Sagalaherang, Kabupaten Subang, Jawa Barat</p>
            <p>Jam Buka: 08.00 - 17.00 WIB</p>
        </div>

        <div class="kode-box">
            <span>Kode Tiket Masuk</span>
            <strong>{{ $pembelianTiket->kode_tiket }}</strong>
        </div>

        <div class="row">
            <span class="label">Tanggal Cetak</span>
            <span class="val">{{ now()->format('d/m/Y H:i') }} WIB</span>
        </div>
        <div class="row">
            <span class="label">Tanggal Kunjungan</span>
            <span class="val">{{ $pembelianTiket->tanggal_kunjungan->format('d/m/Y') }}</span>
        </div>
        <div class="row">
            <span class="label">Nama Pembeli</span>
            <span class="val">{{ $pembelianTiket->nama_pembeli }}</span>
        </div>
        <div class="row">
            <span class="label">Sumber</span>
            <span class="val">{{ strtoupper($pembelianTiket->sumber) }}</span>
        </div>

        <div class="divider"></div>

        <div class="row">
            <span class="label">Jenis Tiket</span>
            <span class="val">{{ $pembelianTiket->tiket?->nama_tiket ?? '-' }}</span>
        </div>
        <div class="row">
            <span class="label">Harga Satuan</span>
            <span class="val">Rp{{ number_format((float) ($pembelianTiket->tiket?->harga ?? 0), 0, ',', '.') }}</span>
        </div>
        <div class="row">
            <span class="label">Jumlah</span>
            <span class="val">{{ $pembelianTiket->jumlah }} orang</span>
        </div>

        <div class="divider"></div>

        <div class="total-row">
            <span>TOTAL BAYAR</span>
            <span>Rp{{ number_format((float) $pembelianTiket->total_harga, 0, ',', '.') }}</span>
        </div>

        <div class="row">
            <span class="label">Status</span>
            <span class="val">{{ $pembelianTiket->status_label }}</span>
        </div>
        <div class="row">
            <span class="label">Petugas</span>
            <span class="val">{{ $pembelianTiket->petugasKasir?->nama ?? Auth::user()->nama }}</span>
        </div>

        <div class="footer">
            Tiket masuk sudah termasuk asuransi perlindungan pengunjung.<br>
            Berlaku untuk 1x masuk pada tanggal kunjungan.<br>
            <strong>Terima kasih atas kunjungan Anda!</strong>
        </div>
    </div>
</body>
</html>
