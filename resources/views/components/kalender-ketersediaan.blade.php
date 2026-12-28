@props([
    'tanggalTerisi' => [],
    'jadwalList' => collect(),
])

<div x-data="{
        bulan: {{ now()->month - 1 }},
        tahun: {{ now()->year }},
        hariIni: '{{ today()->toDateString() }}',
        terisi: @js(array_values($tanggalTerisi)),
        namaBulan: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        namaHari: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
        prevBulan() {
            if (this.bulan === 0) {
                this.bulan = 11;
                this.tahun--;
            } else {
                this.bulan--;
            }
        },
        nextBulan() {
            if (this.bulan === 11) {
                this.bulan = 0;
                this.tahun++;
            } else {
                this.bulan++;
            }
        },
        pad(n) {
            return String(n).padStart(2, '0');
        },
        get cells() {
            const firstDay = new Date(this.tahun, this.bulan, 1).getDay();
            const daysInMonth = new Date(this.tahun, this.bulan + 1, 0).getDate();
            const result = [];
            for (let i = 0; i < firstDay; i++) {
                result.push(null);
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const iso = `${this.tahun}-${this.pad(this.bulan + 1)}-${this.pad(d)}`;
                result.push({
                    day: d,
                    iso: iso,
                    isPast: iso < this.hariIni,
                    isBooked: this.terisi.includes(iso),
                    isToday: iso === this.hariIni,
                });
            }
            return result;
        }
    }" class="bg-white rounded-2xl border border-muted/30 shadow-sm p-5">

    <div class="flex items-center justify-between gap-2 mb-4">
        <div>
            <h3 class="text-sm font-extrabold text-primary-dark">Kalender Ketersediaan</h3>
            <p class="text-[11px] text-muted">Tanggal berwarna merah sudah terisi / penuh.</p>
        </div>

        <div class="flex items-center gap-1.5">
            <button type="button" @click="prevBulan()" class="p-1.5 rounded-lg border border-muted/30 hover:bg-canvas text-muted transition" aria-label="Bulan sebelumnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </button>
            <span class="text-xs font-bold text-primary-dark min-w-[110px] text-center" x-text="namaBulan[bulan] + ' ' + tahun"></span>
            <button type="button" @click="nextBulan()" class="p-1.5 rounded-lg border border-muted/30 hover:bg-canvas text-muted transition" aria-label="Bulan berikutnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </button>
        </div>
    </div>

    <!-- Header Hari -->
    <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-muted mb-1.5">
        <template x-for="hari in namaHari" :key="hari">
            <div class="py-1" x-text="hari"></div>
        </template>
    </div>

    <!-- Grid Tanggal -->
    <div class="grid grid-cols-7 gap-1 text-center text-xs">
        <template x-for="(cell, idx) in cells" :key="idx">
            <div>
                <template x-if="cell === null">
                    <div class="h-8"></div>
                </template>
                <template x-if="cell !== null">
                    <div class="h-8 rounded-lg flex items-center justify-center font-semibold border transition"
                        :class="{
                            'bg-red-100 text-red-800 border-red-300 line-through': cell.isBooked,
                            'bg-canvas text-muted border-transparent': !cell.isBooked && cell.isPast,
                            'bg-canvas text-primary border-muted/30': !cell.isBooked && !cell.isPast && !cell.isToday,
                            'bg-primary text-white border-primary': !cell.isBooked && cell.isToday,
                        }"
                        :title="cell.isBooked ? 'Sudah terisi (Penuh)' : (cell.isPast ? 'Tanggal sudah lewat' : 'Tersedia')"
                        x-text="cell.day">
                    </div>
                </template>
            </div>
        </template>
    </div>

    <!-- Legenda -->
    <div class="mt-4 pt-3 border-t border-muted/20 flex flex-wrap items-center gap-3 text-[11px] text-muted">
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-canvas border border-muted/40"></span> Tersedia
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-red-100 border border-red-300"></span> Terisi / Penuh
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-primary"></span> Hari Ini
        </span>
    </div>

    <!-- Daftar Rentang Tanggal Terisi -->
    <div class="mt-4 pt-3 border-t border-muted/20">
        <h4 class="text-xs font-bold text-primary-dark mb-2">Daftar Jadwal Terisi (Mendatang)</h4>
        @if ($jadwalList->isEmpty())
            <p class="text-xs text-primary bg-canvas border border-muted/30 rounded-lg px-3 py-2">
                Belum ada jadwal yang terisi — seluruh tanggal mendatang saat ini tersedia.
            </p>
        @else
            <ul class="space-y-1.5 text-xs">
                @foreach ($jadwalList as $jadwal)
                    <li class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-red-50/70 border border-red-100 text-red-900">
                        <span class="font-semibold">
                            @if ($jadwal->tanggal_mulai->equalTo($jadwal->tanggal_selesai))
                                {{ $jadwal->tanggal_mulai->format('d M Y') }}
                            @else
                                {{ $jadwal->tanggal_mulai->format('d M Y') }} &ndash; {{ $jadwal->tanggal_selesai->format('d M Y') }}
                            @endif
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $jadwal->status === 'terkonfirmasi' ? 'bg-red-200 text-red-900' : 'bg-amber-200 text-amber-900' }}">
                            {{ $jadwal->status === 'terkonfirmasi' ? 'Penuh' : 'Menunggu Konfirmasi' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>