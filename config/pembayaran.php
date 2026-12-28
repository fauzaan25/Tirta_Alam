<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Informasi Tujuan Pembayaran Resmi - Taman Wisata Tirta Alam
    |--------------------------------------------------------------------------
    | Data di bawah ini merupakan placeholder untuk kebutuhan demo / skripsi
    | dan dapat disesuaikan oleh pengelola kapan saja tanpa mengubah kode.
    */

    'rekening' => [
        [
            'bank' => 'Bank BRI',
            'nomor' => '0123-01-000456-50-8',
            'atas_nama' => 'Taman Wisata Tirta Alam',
        ],
        [
            'bank' => 'Bank BCA',
            'nomor' => '7890-123-456',
            'atas_nama' => 'Taman Wisata Tirta Alam Subang',
        ],
        [
            'bank' => 'Bank Mandiri',
            'nomor' => '132-00-0987654-3',
            'atas_nama' => 'Taman Wisata Tirta Alam',
        ],
    ],

    'qris' => [
        'nama_merchant' => 'Taman Wisata Tirta Alam - Sagalaherang',
        'nmid' => 'ID10202600045678 (Placeholder)',
        'catatan' => 'Pindai QRIS resmi Taman Wisata Tirta Alam menggunakan aplikasi mobile banking atau e-wallet (GoPay, OVO, DANA, ShopeePay, LinkAja), lalu unggah tangkapan layar bukti transaksi berhasil.',
    ],

    'petunjuk' => [
        'Pastikan nominal transfer atau pembayaran QRIS sesuai dengan total tagihan.',
        'Simpan struk transfer atau tangkapan layar transaksi berhasil.',
        'Unggah bukti pembayaran berformat JPG, PNG, atau PDF (maksimal 2 MB).',
        'Kasir akan memverifikasi pembayaran pada jam layanan loket (08.00 - 16.30 WIB).',
    ],
];
