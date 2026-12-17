<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9pt; color: #111; padding: 1.2cm; }
        .title { text-align: center; font-weight: bold; line-height: 1.4; margin-bottom: 12px; }
        table.reg { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        table.reg th, table.reg td { border: 1px solid #333; padding: 4px 6px; vertical-align: top; }
        table.reg th { background: #efefef; text-align: center; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="title">
        PEMERINTAH KOTA SUKABUMI<br>
        REGISTER PEMBAYARAN LANGSUNG (LS) BLUD<br>
        {{ strtoupper($unitBlud?->nama ?? '-') }} — TAHUN ANGGARAN {{ $tahun }}
    </div>

    <table class="reg">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>No SPPD</th>
                <th>Tanggal</th>
                <th>Rekanan</th>
                <th>Kode Rekening &amp; Uraian</th>
                <th>No OPD / No SPD</th>
                <th style="width: 95px;">Nominal (Rp)</th>
                <th style="width: 85px;">Potongan (Rp)</th>
                <th style="width: 95px;">Netto (Rp)</th>
                <th style="width: 65px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ppdLss as $idx => $item)
                @php
                    $opd = $item->opdLs;
                    $spd = $opd?->spdLs;
                    $tgl = $item->tanggal_bayar ?: $item->tanggal_sk;
                    $status = $spd ? 'SPD' : ($opd ? 'OPD' : 'SPPD');
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->nomor }}</td>
                    <td class="text-center">{{ $tgl ? \Carbon\Carbon::parse($tgl)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $item->rekanan?->nama ?: ($item->kepada ?: '-') }}</td>
                    <td>
                        <div><strong>{{ $item->kode_rekening ?: '-' }}</strong></div>
                        <div>{{ $item->uraian ?: '-' }}</div>
                    </td>
                    <td>
                        <div>OPD: {{ $opd?->nomor ?: '-' }}</div>
                        <div>SPD: {{ $spd?->nomor ?: '-' }}</div>
                    </td>
                    <td class="text-end">{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                    <td class="text-end">{{ number_format($item->potongan ?? 0, 0, ',', '.') }}</td>
                    <td class="text-end">{{ number_format($item->jumlah_akhir ?? $item->jumlah, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center">Belum ada data LS untuk periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($ppdLss->isNotEmpty())
        <tfoot>
            <tr>
                <th colspan="6" class="text-end">TOTAL</th>
                <th class="text-end">{{ number_format($ppdLss->sum('jumlah'), 0, ',', '.') }}</th>
                <th class="text-end">{{ number_format($ppdLss->sum('potongan'), 0, ',', '.') }}</th>
                <th class="text-end">{{ number_format($ppdLss->sum('jumlah_akhir'), 0, ',', '.') }}</th>
                <th></th>
            </tr>
        </tfoot>
        @endif
    </table>
</body>
</html>
