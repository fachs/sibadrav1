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
        REGISTER PENGAJUAN UANG PERSEDIAAN (UP) BLUD<br>
        {{ strtoupper($unitBlud?->nama ?? '-') }} — TAHUN ANGGARAN {{ $tahun }}
    </div>

    <table class="reg">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>No SPPD</th>
                <th>Tanggal SPPD</th>
                <th>Uraian</th>
                <th>Rekening Asal</th>
                <th>Rekening Tujuan</th>
                <th>No OPD / No SPD</th>
                <th style="width: 105px;">Jumlah UP (Rp)</th>
                <th style="width: 65px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ppdUps as $idx => $item)
                @php
                    $tgl = $item->tanggal_sppd ?: $item->tanggal_sk;
                    $status = $item->no_spd ? 'SPD' : ($item->no_opd ? 'OPD' : 'SPPD');
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->nomor }}</td>
                    <td class="text-center">{{ $tgl ? \Carbon\Carbon::parse($tgl)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $item->uraian ?: ($item->peruntukkan ?: '-') }}</td>
                    <td>{{ $item->bank_asal ?: '-' }}{{ $item->no_rek && $item->no_rek !== '-' ? ' (' . $item->no_rek . ')' : '' }}</td>
                    <td>{{ $item->bank_tujuan ?: '-' }}{{ $item->no_rek_tujuan && $item->no_rek_tujuan !== '-' ? ' (' . $item->no_rek_tujuan . ')' : '' }}</td>
                    <td>
                        <div>OPD: {{ $item->no_opd ?: '-' }}</div>
                        <div>SPD: {{ $item->no_spd ?: '-' }}</div>
                    </td>
                    <td class="text-end">{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Belum ada data UP untuk periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($ppdUps->isNotEmpty())
        <tfoot>
            <tr>
                <th colspan="7" class="text-end">TOTAL</th>
                <th class="text-end">{{ number_format($ppdUps->sum('jumlah'), 0, ',', '.') }}</th>
                <th></th>
            </tr>
        </tfoot>
        @endif
    </table>
</body>
</html>
