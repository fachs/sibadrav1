<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111; padding: 1.5cm; }
        .title { text-align: center; font-weight: bold; line-height: 1.4; margin-bottom: 12px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 9pt; }
        .meta td { padding: 2px 4px; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 8.5pt; }
        table.items th, table.items td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
        table.items th { background: #f2f2f2; text-align: center; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .ttd { width: 100%; margin-top: 28px; border-collapse: collapse; font-size: 9pt; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ttd-space { height: 60px; }
    </style>
</head>
<body>
    <div class="title">
        PEMERINTAH KOTA SUKABUMI<br>
        LAPORAN PERTANGGUNGJAWABAN PENGELUARAN UP/GU (LPJ UP/GU)<br>
        {{ strtoupper($lpj->unitBlud?->nama ?? '-') }}
    </div>

    <table class="meta">
        <tr>
            <td style="width: 140px;">Nomor LPJ</td>
            <td style="width: 12px;">:</td>
            <td>{{ $lpj->nomor }}</td>
        </tr>
        <tr>
            <td>Bulan / Tahun</td>
            <td>:</td>
            <td>{{ $bulanNama }} {{ $lpj->tahun_anggaran }}</td>
        </tr>
        <tr>
            <td>Tanggal Dibuat</td>
            <td>:</td>
            <td>{{ $lpj->tanggal_dibuat ? $lpj->tanggal_dibuat->locale('id')->translatedFormat('d F Y') : '-' }}</td>
        </tr>
        <tr>
            <td>Status</td>
            <td>:</td>
            <td>{{ $lpj->status === 'disahkan' ? 'Disahkan' : 'Draft' }}</td>
        </tr>
        @if (!empty($lpj->uraian))
        <tr>
            <td>Uraian</td>
            <td>:</td>
            <td>{{ $lpj->uraian }}</td>
        </tr>
        @endif
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 120px;">No Transaksi</th>
                <th style="width: 75px;">Tanggal</th>
                <th style="width: 110px;">Kode Rekening</th>
                <th>Uraian Belanja</th>
                <th style="width: 105px;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lpj->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->no_transaksi ?: '-' }}</td>
                    <td class="text-center">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $item->kode_rekening ?: '-' }}</td>
                    <td>{{ $item->uraian ?: '-' }}</td>
                    <td class="text-end">{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada rincian kwitansi.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="text-end">Total LPJ Pengeluaran UP/GU</th>
                <th class="text-end">{{ number_format($lpj->total_jumlah, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <table class="ttd">
        <tr>
            <td>
                Mengetahui,<br>
                Pemimpin BLUD / Kepala Puskesmas
                <div class="ttd-space"></div>
                <strong>{{ $lpj->unitBlud?->kepala ?? '........................' }}</strong><br>
                NIP. {{ $lpj->unitBlud?->nip_kapus ?? '........................' }}
            </td>
            <td>
                Sukabumi, {{ $lpj->tanggal_dibuat ? $lpj->tanggal_dibuat->locale('id')->translatedFormat('d F Y') : now()->locale('id')->translatedFormat('d F Y') }}<br>
                Bendahara Pengeluaran BLUD
                <div class="ttd-space"></div>
                <strong>{{ $bendaharaUser?->name ?? ($lpj->unitBlud?->b_pengeluaran ?? '........................') }}</strong><br>
                NIP. {{ $bendaharaUser?->nip ?? '........................' }}
            </td>
        </tr>
    </table>
</body>
</html>
