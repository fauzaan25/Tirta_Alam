@php
    $jenis = $filters['jenis'];
@endphp

@if ($jenis === 'pengunjung')
    <table class="data">
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Tanggal Kunjungan</th>
                <th class="text-center">Transaksi</th>
                <th class="text-center">Online</th>
                <th class="text-center">Loket</th>
                <th class="text-center">Total Pengunjung</th>
                <th class="text-right">Total Nilai Tiket</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') }}</td>
                    <td class="text-center">{{ number_format($row['jumlah_transaksi']) }}</td>
                    <td class="text-center">{{ number_format($row['pengunjung_online']) }}</td>
                    <td class="text-center">{{ number_format($row['pengunjung_loket']) }}</td>
                    <td class="text-center"><strong>{{ number_format($row['total_pengunjung']) }}</strong></td>
                    <td class="text-right">Rp{{ number_format((float) $row['total_nilai'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@elseif ($jenis === 'penyewaan')
    <table class="data">
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Kode Sewa</th>
                <th>Nama Penyewa</th>
                <th>Telepon</th>
                <th>Aula / Penginapan</th>
                <th>Jadwal Sewa</th>
                <th class="text-center">Hari</th>
                <th class="text-right">Total Harga</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->kode_sewa }}</td>
                    <td>{{ $item->nama_penyewa }}</td>
                    <td>{{ $item->no_telepon }}</td>
                    <td>{{ $item->fasilitasSewa?->nama ?? '-' }}</td>
                    <td>{{ $item->tanggal_mulai->format('d/m/Y') }} - {{ $item->tanggal_selesai->format('d/m/Y') }}</td>
                    <td class="text-center">{{ $item->jumlah_hari }}</td>
                    <td class="text-right">Rp{{ number_format((float) $item->total_harga, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $item->status_label }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@elseif ($jenis === 'pembayaran')
    <table class="data">
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Waktu Bayar</th>
                <th>Kode Transaksi</th>
                <th>Jenis</th>
                <th>Pelanggan</th>
                <th>Metode</th>
                <th class="text-right">Jumlah</th>
                <th class="text-center">Status</th>
                <th>Verifikator</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->tanggal_bayar ? $item->tanggal_bayar->format('d/m/Y H:i') : '-' }}</td>
                    <td>{{ $item->kode_transaksi }}</td>
                    <td>{{ $item->jenis_transaksi }}</td>
                    <td>{{ $item->nama_pelanggan }}</td>
                    <td>{{ $item->metode_label }}</td>
                    <td class="text-right">Rp{{ number_format((float) $item->jumlah, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $item->status_label }}</td>
                    <td>{{ $item->petugasVerifikasi?->nama ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@else
    <table class="data">
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Kode Tiket</th>
                <th>Tgl. Kunjungan</th>
                <th>Nama Pembeli</th>
                <th>Jenis Tiket</th>
                <th class="text-center">Sumber</th>
                <th class="text-center">Jumlah</th>
                <th class="text-right">Total Harga</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->kode_tiket }}</td>
                    <td>{{ $item->tanggal_kunjungan->format('d/m/Y') }}</td>
                    <td>{{ $item->nama_pembeli }}</td>
                    <td>{{ $item->tiket?->nama_tiket ?? '-' }}</td>
                    <td class="text-center">{{ strtoupper($item->sumber) }}</td>
                    <td class="text-center">{{ $item->jumlah }}</td>
                    <td class="text-right">Rp{{ number_format((float) $item->total_harga, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $item->status_label }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endif
