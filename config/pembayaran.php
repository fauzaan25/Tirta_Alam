<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Informasi Tujuan Pembayaran Resmi - Taman Wisata Tirta Alam
    |--------------------------------------------------------------------------
    | Nomor rekening, nama pemilik rekening, dan NMID QRIS dibaca dari variabel
    | environment (.env) agar nomor rekening asli tidak ditulis langsung di kode.
    */

    'rekening' => [
        [
            'bank' => env('PAYMENT_BRI_BANK_NAME', 'Bank BRI'),
            'nomor' => env('PAYMENT_BRI_ACCOUNT', '0123-01-000456-50-8'),
            'atas_nama' => env('PAYMENT_BRI_ACCOUNT_NAME', 'Taman Wisata Tirta Alam'),
        ],
        [
            'bank' => env('PAYMENT_BCA_BANK_NAME', 'Bank BCA'),
            'nomor' => env('PAYMENT_BCA_ACCOUNT', '7890-123-456'),
            'atas_nama' => env('PAYMENT_BCA_ACCOUNT_NAME', 'Taman Wisata Tirta Alam Subang'),
        ],
        [
            'bank' => env('PAYMENT_MANDIRI_BANK_NAME', 'Bank Mandiri'),
            'nomor' => env('PAYMENT_MANDIRI_ACCOUNT', '132-00-0987654-3'),
            'atas_nama' => env('PAYMENT_MANDIRI_ACCOUNT_NAME', 'Taman Wisata Tirta Alam'),
        ],
    ],

    'qris' => [
        'nama_merchant' => env('PAYMENT_QRIS_MERCHANT_NAME', 'Taman Wisata Tirta Alam - Sagalaherang'),
        'nmid' => env('PAYMENT_QRIS_NMID', 'ID10202600045678'),
        'catatan' => 'Pindai QRIS resmi Taman Wisata Tirta Alam menggunakan aplikasi mobile banking atau e-wallet (GoPay, OVO, DANA, ShopeePay, LinkAja), lalu unggah tangkapan layar bukti transaksi berhasil.',
    ],

    'petunjuk' => [
        'Pastikan nominal transfer atau pembayaran QRIS sesuai dengan total tagihan.',
        'Simpan struk transfer atau tangkapan layar transaksi berhasil.',
        'Unggah bukti pembayaran berformat JPG, PNG, atau PDF (maksimal 2 MB).',
        'Kasir akan memverifikasi pembayaran pada jam layanan loket (08.00 - 16.30 WIB).',
    ],
];
