@php
    $jenis = $filters['jenis'];
@endphp

@if ($jenis === 'pengunjung')
    <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
        <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
            <tr>
                <th class="px-4 py-3 w-12 text-center">No</th>
                <th class="px-4 py-3">Tanggal Kunjungan</th>
                <th class="px-4 py-3 text-center">Jumlah Transaksi</th>
                <th class="px-4 py-3 text-center">Pengunjung Online</th>
                <th class="px-4 py-3 text-center">Pengunjung Loket</th>
                <th class="px-4 py-3 text-center">Total Pengunjung (Tiket)</th>
                <th class="px-4 py-3 text-right">Total Nilai Tiket</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-muted/20 text-primary-dark">
            @forelse ($data as $index => $row)
                <tr class="hover:bg-canvas">
                    <td class="px-4 py-3 text-center text-muted">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 font-semibold text-primary-dark">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-center">{{ number_format($row['jumlah_transaksi']) }}</td>
                    <td class="px-4 py-3 text-center text-primary font-medium">{{ number_format($row['pengunjung_online']) }}</td>
                    <td class="px-4 py-3 text-center text-purple-700 font-medium">{{ number_format($row['pengunjung_loket']) }}</td>
                    <td class="px-4 py-3 text-center font-extrabold text-primary">{{ number_format($row['total_pengunjung']) }} orang</td>
                    <td class="px-4 py-3 text-right font-bold text-primary-dark">Rp{{ number_format((float) $row['total_nilai'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-5 py-10 text-center text-muted font-medium">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@elseif ($jenis === 'penyewaan')
    <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
        <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
            <tr>
                <th class="px-4 py-3 w-12 text-center">No</th>
                <th class="px-4 py-3">Kode Sewa</th>
                <th class="px-4 py-3">Penyewa &amp; Telp</th>
                <th class="px-4 py-3">Aula / Penginapan</th>
                <th class="px-4 py-3">Jadwal Sewa</th>
                <th class="px-4 py-3 text-center">Durasi</th>
                <th class="px-4 py-3">Sumber</th>
                <th class="px-4 py-3 text-right">Total Harga</th>
                <th class="px-4 py-3 text-center">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-muted/20 text-primary-dark">
            @forelse ($data as $index => $item)
                <tr class="hover:bg-canvas">
                    <td class="px-4 py-3 text-center text-muted">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 font-mono font-bold text-primary whitespace-nowrap">{{ $item->kode_sewa }}</td>
                    <td class="px-4 py-3">
                        <span class="font-semibold text-primary-dark block">{{ $item->nama_penyewa }}</span>
                        <span class="text-[11px] text-muted">{{ $item->no_telepon }}</span>
                    </td>
                    <td class="px-4 py-3 font-medium text-primary-dark">{{ $item->fasilitasSewa?->nama ?? '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->tanggal_mulai->format('d M Y') }} &ndash; {{ $item->tanggal_selesai->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-center">{{ $item->jumlah_hari }} hari</td>
                    <td class="px-4 py-3 uppercase text-[11px] font-semibold">{{ $item->sumber }}</td>
                    <td class="px-4 py-3 text-right font-bold text-primary-dark whitespace-nowrap">Rp{{ number_format((float) $item->total_harga, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary-dark">{{ $item->status_label }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-5 py-10 text-center text-muted font-medium">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@elseif ($jenis === 'pembayaran')
    <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
        <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
            <tr>
                <th class="px-4 py-3 w-12 text-center">No</th>
                <th class="px-4 py-3">Waktu Bayar</th>
                <th class="px-4 py-3">Kode Transaksi</th>
                <th class="px-4 py-3">Jenis</th>
                <th class="px-4 py-3">Pelanggan</th>
                <th class="px-4 py-3">Metode</th>
                <th class="px-4 py-3 text-right">Jumlah</th>
                <th class="px-4 py-3 text-center">Status</th>
                <th class="px-4 py-3">Verifikator</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-muted/20 text-primary-dark">
            @forelse ($data as $index => $item)
                <tr class="hover:bg-canvas">
                    <td class="px-4 py-3 text-center text-muted">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->tanggal_bayar ? $item->tanggal_bayar->format('d M Y H:i') : '-' }}</td>
                    <td class="px-4 py-3 font-mono font-bold text-primary whitespace-nowrap">{{ $item->kode_transaksi }}</td>
                    <td class="px-4 py-3">{{ $item->jenis_transaksi }}</td>
                    <td class="px-4 py-3 font-semibold text-primary-dark">{{ $item->nama_pelanggan }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->metode_label }}</td>
                    <td class="px-4 py-3 text-right font-bold text-primary-dark whitespace-nowrap">Rp{{ number_format((float) $item->jumlah, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary-dark">{{ $item->status_label }}</span>
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $item->petugasVerifikasi?->nama ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-5 py-10 text-center text-muted font-medium">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@else
    <table class="min-w-full divide-y divide-muted/20 text-left text-xs">
        <thead class="bg-canvas text-muted uppercase tracking-wider font-semibold">
            <tr>
                <th class="px-4 py-3 w-12 text-center">No</th>
                <th class="px-4 py-3">Kode Tiket</th>
                <th class="px-4 py-3">Tgl. Kunjungan</th>
                <th class="px-4 py-3">Nama Pembeli</th>
                <th class="px-4 py-3">Jenis Tiket</th>
                <th class="px-4 py-3">Sumber</th>
                <th class="px-4 py-3 text-center">Jumlah</th>
                <th class="px-4 py-3 text-right">Total Harga</th>
                <th class="px-4 py-3 text-center">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-muted/20 text-primary-dark">
            @forelse ($data as $index => $item)
                <tr class="hover:bg-canvas">
                    <td class="px-4 py-3 text-center text-muted">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 font-mono font-bold text-primary whitespace-nowrap">{{ $item->kode_tiket }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->tanggal_kunjungan->format('d M Y') }}</td>
                    <td class="px-4 py-3 font-semibold text-primary-dark">{{ $item->nama_pembeli }}</td>
                    <td class="px-4 py-3">{{ $item->tiket?->nama_tiket ?? '-' }}</td>
                    <td class="px-4 py-3 uppercase text-[11px] font-semibold">{{ $item->sumber }}</td>
                    <td class="px-4 py-3 text-center font-bold text-primary-dark">{{ $item->jumlah }}</td>
                    <td class="px-4 py-3 text-right font-bold text-primary-dark whitespace-nowrap">Rp{{ number_format((float) $item->total_harga, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-canvas text-primary-dark">{{ $item->status_label }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-5 py-10 text-center text-muted font-medium">Data tidak tersedia</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endif
