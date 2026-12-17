<!DOCTYPE html>
<html lang="id">
    @php \Carbon\Carbon::setLocale('id'); @endphp
<head>
    <meta charset="UTF-8">
    <title>SK Penetapan Uang Persediaan BLUD {{ $unitBlud->nama }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', serif;
            font-size: 11.5pt;
            color: #000;
            padding: 1.8cm 2.2cm;
            line-height: 1.5;
        }
        .kop {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 16px;
        }
        .kop .pemda { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
        .kop .unit { font-size: 13pt; font-weight: bold; text-transform: uppercase; }
        .kop .alamat { font-size: 9.5pt; }
        .judul {
            text-align: center;
            font-weight: bold;
            margin-bottom: 14px;
            line-height: 1.45;
        }
        .judul .upper { text-transform: uppercase; }
        .section { margin-bottom: 10px; }
        table.struktur { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.struktur td { vertical-align: top; padding: 3px 0; }
        table.struktur td.lbl { width: 22%; font-weight: bold; }
        table.struktur td.sep { width: 3%; text-align: center; }
        table.struktur td.val { width: 75%; text-align: justify; }
        .memutuskan {
            text-align: center;
            font-weight: bold;
            letter-spacing: 2px;
            margin: 12px 0 8px;
        }
        .ringkasan {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px;
        }
        .ringkasan th, .ringkasan td {
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 10.5pt;
        }
        .ringkasan th { background: #f2f2f2; text-align: left; }
        .text-end { text-align: right; }
        .ttd {
            margin-top: 28px;
            width: 46%;
            margin-left: 54%;
            text-align: left;
            line-height: 1.5;
        }
        .ttd .space { height: 64px; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="pemda">PEMERINTAH KOTA SUKABUMI</div>
        <div class="unit">BLUD {{ strtoupper($unitBlud->nama) }}</div>
        @if($unitBlud->alamat)
            <div class="alamat">{{ $unitBlud->alamat }}</div>
        @endif
    </div>

    <div class="judul">
        <div class="upper">KEPUTUSAN PEMIMPIN BLUD {{ strtoupper($unitBlud->nama) }}</div>
        <div>NOMOR : {{ $noSk !== '' ? $noSk : '........................................' }}</div>
        <div style="margin-top: 6px;" class="upper">TENTANG</div>
        <div class="upper">PENETAPAN BESARAN UANG PERSEDIAAN (UP)</div>
        <div class="upper">BADAN LAYANAN UMUM DAERAH {{ strtoupper($unitBlud->nama) }}</div>
        <div class="upper">TAHUN ANGGARAN {{ $tahun }}</div>
    </div>

    <div style="text-align: center; font-weight: bold; margin-bottom: 10px;">
        PEMIMPIN BLUD {{ strtoupper($unitBlud->nama) }},
    </div>

    <table class="struktur">
        <tr>
            <td class="lbl">Menimbang</td>
            <td class="sep">:</td>
            <td class="val">
                bahwa untuk kelancaran pelaksanaan kegiatan operasional dan pembiayaan pengeluaran pada BLUD {{ $unitBlud->nama }} Tahun Anggaran {{ $tahun }}, perlu menetapkan besaran Uang Persediaan (UP) dengan Keputusan Pemimpin BLUD.
            </td>
        </tr>
        <tr>
            <td class="lbl">Mengingat</td>
            <td class="sep">:</td>
            <td class="val">
                1. Peraturan Menteri Dalam Negeri Nomor 79 Tahun 2018 tentang Badan Layanan Umum Daerah;<br>
                2. Peraturan Pemerintah Nomor 12 Tahun 2019 tentang Pengelolaan Keuangan Daerah;<br>
                3. Dokumen Pelaksanaan Anggaran (RBA/DBA) BLUD {{ $unitBlud->nama }} Tahun Anggaran {{ $tahun }}.
            </td>
        </tr>
    </table>

    <div class="memutuskan">MEMUTUSKAN</div>

    <table class="struktur">
        <tr>
            <td class="lbl">Menetapkan</td>
            <td class="sep">:</td>
            <td class="val">KEPUTUSAN PEMIMPIN BLUD {{ strtoupper($unitBlud->nama) }} TENTANG PENETAPAN BESARAN UANG PERSEDIAAN (UP) TAHUN ANGGARAN {{ $tahun }}.</td>
        </tr>
        <tr>
            <td class="lbl">KESATU</td>
            <td class="sep">:</td>
            <td class="val">
                Menetapkan besaran Uang Persediaan (UP) BLUD {{ $unitBlud->nama }} Tahun Anggaran {{ $tahun }} sebesar
                <strong>Rp {{ number_format($besaranUp, 0, ',', '.') }}</strong>
                (<em>{{ trim(terbilangRupiah((int) round($besaranUp))) }}</em>).
            </td>
        </tr>
        <tr>
            <td class="lbl">KEDUA</td>
            <td class="sep">:</td>
            <td class="val">
                Penetapan besaran Uang Persediaan sebagaimana dimaksud pada Diktum KESATU dihitung menggunakan metode
                <strong>{{ $metode === \App\Models\PenetapanUp::METODE_RENCANA ? 'Berdasarkan Rencana Pembayaran UP/GU' : 'Berdasarkan Pagu Anggaran' }}</strong>
                dengan rincian sebagai berikut:
            </td>
        </tr>
    </table>

    <table class="ringkasan">
        <tr>
            <th style="width: 58%;">Uraian Perhitungan</th>
            <th style="width: 42%;" class="text-end">Nilai</th>
        </tr>
        <tr>
            <td>Total Pagu Belanja BLUD Tahun {{ $tahun }}</td>
            <td class="text-end">Rp {{ number_format($totalBelanja, 0, ',', '.') }}</td>
        </tr>
        @if($metode === \App\Models\PenetapanUp::METODE_RENCANA)
            <tr>
                <td>Total Rencana Pembayaran UP/GU</td>
                <td class="text-end">Rp {{ number_format($totalUpGu, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Rencana Penggantian UP</td>
                <td class="text-end">{{ $frekuensi }} kali</td>
            </tr>
        @endif
        <tr>
            <td>Batas Maksimal Perhitungan UP</td>
            <td class="text-end">Rp {{ number_format($batasMaksimal, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Besaran Uang Persediaan (UP) Ditetapkan</th>
            <th class="text-end">Rp {{ number_format($besaranUp, 0, ',', '.') }}</th>
        </tr>
    </table>

    <table class="struktur">
        <tr>
            <td class="lbl">KETIGA</td>
            <td class="sep">:</td>
            <td class="val">Uang Persediaan dikelola oleh Bendahara Pengeluaran BLUD dan dipertanggungjawabkan sesuai ketentuan peraturan perundang-undangan.</td>
        </tr>
        <tr>
            <td class="lbl">KEEMPAT</td>
            <td class="sep">:</td>
            <td class="val">Keputusan ini mulai berlaku sejak tanggal ditetapkan pada Tahun Anggaran {{ $tahun }}.</td>
        </tr>
    </table>

    <div class="ttd">
        <div>Ditetapkan di Sukabumi</div>
        <div>Pada tanggal {{ $tanggalSk ? \Carbon\Carbon::parse($tanggalSk)->translatedFormat('d F Y') : '........................ ' . $tahun }}</div>
        <div style="margin-top: 6px;">Pemimpin BLUD {{ $unitBlud->nama }},</div>
        <div class="space"></div>
        <div><strong><u>{{ $unitBlud->kepala ?: '( ............................................ )' }}</u></strong></div>
        <div>NIP. {{ $unitBlud->nip_kapus ?: '....................................' }}</div>
    </div>
</body>
</html>
