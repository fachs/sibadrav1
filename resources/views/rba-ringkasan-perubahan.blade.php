@extends('layouts.vertical', ['title' => 'Ringkasan Perubahan RBA', 'subTitle' => 'RBA Perubahan'])
@section('css')
    <link rel="stylesheet" href="{{ asset('css/rba-tables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rba-perubahan.css') }}">
    @include('partials.rba-agregat-styles')
@endsection
@section('content')
@include('partials.rba-tahun-filter', ['tahunRba' => $tahun])
@php
    if (!function_exists('aggregateDataByPrefixPerubahan')) {
        function aggregateDataByPrefixPerubahan($groupedData, $isBelanja = false, $isPerubahan = false) {
            $aggregated = [];
            
            foreach($groupedData as $kodeGroup => $items) {
                foreach($items as $item) {
                    if ($isBelanja) {
                        $kodeFull = optional($item->akuns)->kode_rek ?? '';
                        $jumlah_sebelum = (float) $item->jumlah_harga;
                        $jumlah_setelah = $isPerubahan ? ((float) ($item->proposed_jumlah_harga ?? $item->jumlah_harga)) : ((float) $item->jumlah_harga);
                    } else {
                        $kodeFull = $item->kode_rek;
                        $jumlah_sebelum = (float) $item->jumlah;
                        $jumlah_setelah = $isPerubahan ? ((float) ($item->jumlah_perubahan ?? $item->jumlah)) : ((float) $item->jumlah);
                    }
                    
                    if (empty($kodeFull)) continue;
                    
                    $parts = explode('.', $kodeFull);
                    $prefix2 = implode('.', array_slice($parts, 0, 2));
                    $prefix3 = implode('.', array_slice($parts, 0, 3));
                    
                    if (!isset($aggregated[$prefix2])) {
                        $label2 = 'AKUMULASI ' . $prefix2;
                        if ($prefix2 == '5.1') $label2 = 'BELANJA OPERASI';
                        elseif ($prefix2 == '5.2') $label2 = 'BELANJA MODAL';
                        elseif ($prefix2 == '5.3') $label2 = 'BELANJA TAK TERDUGA';
                        elseif ($prefix2 == '5.4') $label2 = 'BELANJA TRANSFER';
                        elseif ($prefix2 == '4.1') $label2 = 'JASA LAYANAN';
                        elseif ($prefix2 == '4.2') $label2 = 'HIBAH';
                        elseif ($prefix2 == '4.3') $label2 = 'HASIL KERJASAMA';
                        elseif ($prefix2 == '4.4') $label2 = 'APBD';
                        elseif ($prefix2 == '4.5') $label2 = 'Lain-lain Pendapatan BLUD yang Sah';
                        elseif ($prefix2 == '6.1') $label2 = 'PENERIMAAN PEMBIAYAAN';
                        elseif ($prefix2 == '6.2') $label2 = 'PENGELUARAN PEMBIAYAAN';
                        
                        $aggregated[$prefix2] = [
                            'kode_rek' => $prefix2,
                            'uraian' => $label2,
                            'jumlah_sebelum' => 0,
                            'jumlah_setelah' => 0,
                            'children' => []
                        ];
                    }
                    
                    if (!isset($aggregated[$prefix2]['children'][$prefix3])) {
                        $label3 = 'Akumulasi ' . $prefix3;
                        if ($prefix3 == '5.1.01') $label3 = 'Belanja Pegawai BLUD';
                        elseif ($prefix3 == '5.1.02') $label3 = 'Belanja Barang dan Jasa BLUD';
                        elseif ($prefix3 == '5.2.02') $label3 = 'Belanja Modal Peralatan dan Mesin BLUD';
                        elseif ($prefix3 == '5.2.03') $label3 = 'Belanja Modal Gedung dan Bangunan BLUD';
                        elseif ($prefix3 == '5.2.04') $label3 = 'Belanja Modal Jalan, Jaringan dan Irigasi BLUD';
                        
                        if (str_starts_with($prefix3, '4.')) {
                            if ($prefix3 == '4.1.02') $label3 = 'Retribusi Daerah';
                            elseif ($prefix3 == '4.1.04') $label3 = 'Lain-lain PAD yang Sah';
                            elseif ($prefix2 == '4.1') $label3 = 'Jasa Layanan BLUD';
                            elseif ($prefix2 == '4.2') $label3 = 'Hibah BLUD';
                            elseif ($prefix2 == '4.3') $label3 = 'Hasil Kerjasama BLUD';
                            elseif ($prefix2 == '4.4') $label3 = 'APBD BLUD';
                            elseif ($prefix2 == '4.5') $label3 = 'Lain-lain Pendapatan BLUD yang Sah';
                        } elseif (str_starts_with($prefix3, '6.')) {
                            if ($prefix2 == '6.1') $label3 = 'Penerimaan Pembiayaan BLUD';
                            elseif ($prefix2 == '6.2') $label3 = 'Pengeluaran Pembiayaan BLUD';
                        }
                        
                        $aggregated[$prefix2]['children'][$prefix3] = [
                            'kode_rek' => $prefix3,
                            'uraian' => $label3,
                            'jumlah_sebelum' => 0,
                            'jumlah_setelah' => 0
                        ];
                    }
                    
                    $aggregated[$prefix2]['jumlah_sebelum'] += $jumlah_sebelum;
                    $aggregated[$prefix2]['jumlah_setelah'] += $jumlah_setelah;
                    $aggregated[$prefix2]['children'][$prefix3]['jumlah_sebelum'] += $jumlah_sebelum;
                    $aggregated[$prefix2]['children'][$prefix3]['jumlah_setelah'] += $jumlah_setelah;
                }
            }
            
            ksort($aggregated);
            foreach($aggregated as &$group) {
                ksort($group['children']);
            }
            return $aggregated;
        }
    }
    
    $pendapatanAgg = aggregateDataByPrefixPerubahan($pendapatan['grouped'], false, true);
    $totalPendapatanSebelum = array_sum(array_column($pendapatanAgg, 'jumlah_sebelum'));
    $totalPendapatanSetelah = array_sum(array_column($pendapatanAgg, 'jumlah_setelah'));

    $belanjaAgg = aggregateDataByPrefixPerubahan($belanja['grouped'], true, true);
    $totalBelanjaSebelum = array_sum(array_column($belanjaAgg, 'jumlah_sebelum'));
    $totalBelanjaSetelah = array_sum(array_column($belanjaAgg, 'jumlah_setelah'));

    $pembiayaanAgg = aggregateDataByPrefixPerubahan($pembiayaan['grouped'], false, true);
    
    $surplusDefisitSebelum = $totalPendapatanSebelum - $totalBelanjaSebelum;
    $surplusDefisitSetelah = $totalPendapatanSetelah - $totalBelanjaSetelah;
    
    $penerimaanPembiayaanSebelum = $pembiayaanAgg['6.1']['jumlah_sebelum'] ?? 0;
    $penerimaanPembiayaanSetelah = $pembiayaanAgg['6.1']['jumlah_setelah'] ?? 0;
    $pengeluaranPembiayaanSebelum = $pembiayaanAgg['6.2']['jumlah_sebelum'] ?? 0;
    $pengeluaranPembiayaanSetelah = $pembiayaanAgg['6.2']['jumlah_setelah'] ?? 0;
    
    $pembiayaanNettoSebelum = $penerimaanPembiayaanSebelum - $pengeluaranPembiayaanSebelum;
    $pembiayaanNettoSetelah = $penerimaanPembiayaanSetelah - $pengeluaranPembiayaanSetelah;
    
    $silpaSebelum = $surplusDefisitSebelum + $pembiayaanNettoSebelum;
    $silpaSetelah = $surplusDefisitSetelah + $pembiayaanNettoSetelah;
@endphp

@php
    $ringkasanMetrics = [
        ['label' => 'SURPLUS / DEFISIT', 'value' => $surplusDefisitSetelah, 'before' => $surplusDefisitSebelum, 'icon' => 'ri-scales-line', 'tone' => 'primary'],
        ['label' => 'PEMBIAYAAN NETTO', 'value' => $pembiayaanNettoSetelah, 'before' => $pembiayaanNettoSebelum, 'icon' => 'ri-exchange-funds-line', 'tone' => 'success'],
        ['label' => 'SISA LEBIH PEMBIAYAAN ANGGARAN TAHUN BERKENAAN (SILPA)', 'value' => $silpaSetelah, 'before' => $silpaSebelum, 'icon' => 'ri-calculator-line', 'tone' => 'warning'],
    ];
    $ringkasanSections = [
        ['kode' => '4', 'label' => 'PENDAPATAN BLUD', 'groups' => $pendapatanAgg, 'tone' => 'primary'],
        ['kode' => '5', 'label' => 'BELANJA', 'groups' => $belanjaAgg, 'tone' => 'info'],
        ['kode' => '6', 'label' => 'PEMBIAYAAN', 'groups' => $pembiayaanAgg, 'tone' => 'success'],
    ];
@endphp
<div class="row g-3 mb-4">
    @foreach($ringkasanMetrics as $metric)
        <div class="col-12 col-md-4">
            <div class="card rba-budget rba-change h-100 mb-0">
                <div class="card-body rba-metric">
                    <div class="rba-metric-top"><span class="rba-heading-icon rba-metric-icon--{{ $metric['tone'] }}"><i class="{{ $metric['icon'] }}" aria-hidden="true"></i></span><span class="rba-count">{{ $tahun }}</span></div>
                    <p class="rba-metric-label">{{ $metric['label'] }}</p>
                    <h4 class="rba-metric-value {{ $metric['value'] < 0 ? 'rba-metric-negative' : '' }}">Rp {{ number_format($metric['value'], 2, ',', '.') }}</h4>
                    <div class="rba-metric-before"><span>Sesudah perubahan</span>Sebelum: Rp {{ number_format($metric['before'], 2, ',', '.') }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@php
    $user = auth()->user();
    $isPerencanaanOrSuperuser = $isPerencanaanOrSuperuser ?? ($user->hasAnyRole(['Superuser', 'Perencanaan', 'Dinas', 'Dinas Kesehatan']) || $user->isDinasKesehatan());
    $isAllBlud = $isAllBlud ?? ($isPerencanaanOrSuperuser && (!request()->has('puskesmas') || request('puskesmas') == ''));
    $filledUnitCount = collect($agregatRingkasan ?? [])->filter(fn ($r) => ($r['pendapatan'] ?? 0) != 0 || ($r['belanja'] ?? 0) != 0 || ($r['penerimaan_pembiayaan'] ?? 0) != 0 || ($r['pengeluaran_pembiayaan'] ?? 0) != 0)->count();
@endphp
<div class="card rba-budget rba-change">
    <div class="card-body">
        <div class="rba-toolbar">
            @if($isPerencanaanOrSuperuser)
                <form action="{{ route('rba-perubahan.ringkasan') }}" method="GET" class="rba-filter rba-filter--summary d-flex align-items-center gap-2">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <label for="puskesmas" class="form-label mb-0 fw-semibold text-nowrap"><i class="ri-hospital-line me-1 text-primary"></i>Unit BLUD:</label>
                    <select name="puskesmas" id="puskesmas" class="form-select form-select-sm" style="min-width: 240px;" onchange="this.form.submit()">
                        <option value="">Semua Unit BLUD (Rekap Agregat)</option>
                        @foreach($puskesmasList as $pusk)<option value="{{ $pusk->nama }}" @selected(request('puskesmas') === $pusk->nama)>{{ $pusk->nama }}</option>@endforeach
                    </select>
                    @if(request()->filled('puskesmas'))<a href="{{ route('rba-perubahan.ringkasan', ['tahun' => $tahun]) }}" class="btn btn-sm btn-outline-secondary" title="Kembali ke rekap agregat seluruh BLUD"><i class="ri-refresh-line me-1"></i>Semua BLUD</a>@endif
                </form>
            @endif
            <div class="rba-toolbar-actions d-flex flex-wrap gap-2">
                <a href="{{ route('rba-perubahan.ringkasan.pdf', ['tahun' => $tahun, 'puskesmas' => request('puskesmas')]) }}" class="btn btn-success"><i class="ri-file-pdf-2-line" aria-hidden="true"></i> Unduh PDF</a>
                <a href="{{ route('rba-perubahan.ringkasan.excel', ['tahun' => $tahun, 'puskesmas' => request('puskesmas')]) }}" class="btn btn-outline-success"><i class="ri-file-excel-2-line" aria-hidden="true"></i> Unduh Excel</a>
            </div>
        </div>

        @if($isAllBlud)
            <div class="rba-agregat-header">
                <div>
                    <h5 class="rba-agregat-title">
                        <i class="ri-table-2 text-primary"></i>
                        <span>Matriks Kumulatif Ringkasan Perubahan RBA Seluruh BLUD</span>
                    </h5>
                    <p class="rba-agregat-subtitle">
                        Tahun Anggaran <strong>{{ $tahun }}</strong> · Klik nama Puskesmas atau tombol <strong>Rincian</strong> untuk membuka rincian perbandingan perubahan per unit BLUD.
                    </p>
                </div>
                <div class="rba-agregat-controls">
                    <div class="rba-agregat-search">
                        <i class="ri-search-line"></i>
                        <input type="search" class="form-control form-control-sm" placeholder="Cari Puskesmas / BLUD..." aria-label="Cari Puskesmas" oninput="filterAgregatRows(this, 'agregat-ringkasan-perubahan-table')">
                    </div>
                    <span class="badge bg-primary-subtle text-primary px-3 py-2 fs-12">
                        <i class="ri-hospital-line me-1"></i>{{ $filledUnitCount }} / {{ count($agregatRingkasan ?? []) }} Unit Terisi
                    </span>
                </div>
            </div>

            <div class="table-responsive rba-table-wrap" role="region" aria-label="Tabel Kumulatif Ringkasan Perubahan RBA Seluruh BLUD" tabindex="0">
                <table class="table align-middle rba-table rba-table--agregat" id="agregat-ringkasan-perubahan-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center" style="width: 48px;">No</th>
                            <th scope="col">
                                <div class="agregat-col-header agregat-col-header--start">
                                    <span class="agregat-col-code">UNIT BLUD</span>
                                    <span class="agregat-col-label">Nama Puskesmas / Unit BLUD</span>
                                </div>
                            </th>
                            <th scope="col" class="text-end">
                                <div class="agregat-col-header">
                                    <span class="agregat-col-code">4</span>
                                    <span class="agregat-col-label">Pendapatan (Rp)</span>
                                </div>
                            </th>
                            <th scope="col" class="text-end">
                                <div class="agregat-col-header">
                                    <span class="agregat-col-code">5</span>
                                    <span class="agregat-col-label">Belanja (Rp)</span>
                                </div>
                            </th>
                            <th scope="col" class="text-end">
                                <div class="agregat-col-header">
                                    <span class="agregat-col-code">4 - 5</span>
                                    <span class="agregat-col-label">Surplus / Defisit (Rp)</span>
                                </div>
                            </th>
                            <th scope="col" class="text-end">
                                <div class="agregat-col-header">
                                    <span class="agregat-col-code">6.1</span>
                                    <span class="agregat-col-label">Penerimaan Pembiayaan (Rp)</span>
                                </div>
                            </th>
                            <th scope="col" class="text-end">
                                <div class="agregat-col-header">
                                    <span class="agregat-col-code">6.2</span>
                                    <span class="agregat-col-label">Pengeluaran Pembiayaan (Rp)</span>
                                </div>
                            </th>
                            <th scope="col" class="text-end">
                                <div class="agregat-col-header">
                                    <span class="agregat-col-code">NETTO</span>
                                    <span class="agregat-col-label">Pembiayaan Netto (Rp)</span>
                                </div>
                            </th>
                            <th scope="col" class="text-end agregat-total-col">
                                <div class="agregat-col-header">
                                    <span class="agregat-col-code agregat-col-code--total">SILPA</span>
                                    <span class="agregat-col-label text-success">SiLPA (Rp)</span>
                                </div>
                            </th>
                            <th scope="col" class="text-center" style="width: 95px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($agregatRingkasan ?? [] as $idx => $row)
                            @php
                                $pVal = (float) ($row['pendapatan'] ?? 0);
                                $bVal = (float) ($row['belanja'] ?? 0);
                                $sdVal = (float) ($row['surplus_defisit'] ?? 0);
                                $ftVal = (float) ($row['penerimaan_pembiayaan'] ?? 0);
                                $fkVal = (float) ($row['pengeluaran_pembiayaan'] ?? 0);
                                $fnVal = (float) ($row['pembiayaan_netto'] ?? 0);
                                $sVal = (float) ($row['silpa'] ?? 0);
                            @endphp
                            <tr data-unit-name="{{ strtolower($row['nama']) }}">
                                <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="agregat-unit-cell">
                                        <a href="{{ route('rba-perubahan.ringkasan', ['puskesmas' => $row['nama'], 'tahun' => $tahun]) }}" class="agregat-unit-link" title="Lihat rincian perubahan ringkasan {{ $row['nama'] }}">
                                            <span class="agregat-unit-icon"><i class="ri-hospital-line"></i></span>
                                            <span>{{ $row['nama'] }}</span>
                                        </a>
                                    </div>
                                </td>
                                <td class="text-end rba-amount {{ $pVal != 0 ? 'agregat-val-positive' : 'agregat-val-zero' }}">{{ number_format($pVal, 2, ',', '.') }}</td>
                                <td class="text-end rba-amount {{ $bVal != 0 ? 'agregat-val-positive' : 'agregat-val-zero' }}">{{ number_format($bVal, 2, ',', '.') }}</td>
                                <td class="text-end rba-amount {{ $sdVal < 0 ? 'text-danger fw-semibold' : ($sdVal > 0 ? 'agregat-val-positive' : 'agregat-val-zero') }}">{{ number_format($sdVal, 2, ',', '.') }}</td>
                                <td class="text-end rba-amount {{ $ftVal != 0 ? 'agregat-val-positive' : 'agregat-val-zero' }}">{{ number_format($ftVal, 2, ',', '.') }}</td>
                                <td class="text-end rba-amount {{ $fkVal != 0 ? 'agregat-val-positive' : 'agregat-val-zero' }}">{{ number_format($fkVal, 2, ',', '.') }}</td>
                                <td class="text-end rba-amount {{ $fnVal < 0 ? 'text-danger fw-semibold' : ($fnVal > 0 ? 'agregat-val-positive' : 'agregat-val-zero') }}">{{ number_format($fnVal, 2, ',', '.') }}</td>
                                <td class="text-end rba-amount agregat-total-col fw-bold {{ $sVal < 0 ? 'text-danger' : ($sVal > 0 ? 'text-success' : 'agregat-val-zero') }}">{{ number_format($sVal, 2, ',', '.') }}</td>
                                <td class="text-center">
                                    <a href="{{ route('rba-perubahan.ringkasan', ['puskesmas' => $row['nama'], 'tahun' => $tahun]) }}" class="btn btn-sm btn-soft-primary px-2 py-1" title="Lihat rincian perubahan ringkasan {{ $row['nama'] }}">
                                        <i class="ri-eye-line me-1"></i>Rincian
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted p-4">Belum ada data ringkasan perubahan RBA untuk tahun anggaran {{ $tahun }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <th scope="row" colspan="2" class="text-center">TOTAL KESELURUHAN</th>
                            <td class="text-end rba-amount">{{ number_format($totalAgregatRingkasan['pendapatan'] ?? 0, 2, ',', '.') }}</td>
                            <td class="text-end rba-amount">{{ number_format($totalAgregatRingkasan['belanja'] ?? 0, 2, ',', '.') }}</td>
                            <td class="text-end rba-amount {{ ($totalAgregatRingkasan['surplus_defisit'] ?? 0) < 0 ? 'text-danger' : '' }}">{{ number_format($totalAgregatRingkasan['surplus_defisit'] ?? 0, 2, ',', '.') }}</td>
                            <td class="text-end rba-amount">{{ number_format($totalAgregatRingkasan['penerimaan_pembiayaan'] ?? 0, 2, ',', '.') }}</td>
                            <td class="text-end rba-amount">{{ number_format($totalAgregatRingkasan['pengeluaran_pembiayaan'] ?? 0, 2, ',', '.') }}</td>
                            <td class="text-end rba-amount">{{ number_format($totalAgregatRingkasan['pembiayaan_netto'] ?? 0, 2, ',', '.') }}</td>
                            <td class="text-end rba-amount fs-6 {{ ($totalAgregatRingkasan['silpa'] ?? 0) < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($totalAgregatRingkasan['silpa'] ?? 0, 2, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <script>
                function filterAgregatRows(input, tableId) {
                    var q = (input.value || '').toLowerCase().trim();
                    var rows = document.querySelectorAll('#' + tableId + ' tbody tr[data-unit-name]');
                    rows.forEach(function (tr) {
                        var name = tr.getAttribute('data-unit-name') || '';
                        tr.style.display = (!q || name.indexOf(q) !== -1) ? '' : 'none';
                    });
                }
            </script>
        @else
            @if($isPerencanaanOrSuperuser)
                <div class="rba-unit-banner">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ri-hospital-fill fs-18"></i>
                        <span>Menampilkan Rincian Ringkasan Perubahan RBA Unit BLUD: <strong>{{ request('puskesmas') ?: auth()->user()->upt }}</strong></span>
                    </div>
                    <a href="{{ route('rba-perubahan.ringkasan', ['tahun' => $tahun]) }}" class="btn btn-sm btn-info text-white">
                        <i class="ri-arrow-left-line me-1"></i> Kembali ke Rekap Agregat Seluruh BLUD
                    </a>
                </div>
            @endif
        <h5 class="visually-hidden" id="ringkasan-perubahan-table-title">Ringkasan Perubahan RBA</h5>
        <div class="table-responsive rba-table-wrap" role="region" aria-labelledby="ringkasan-perubahan-table-title" tabindex="0">
            <table class="table align-middle rba-table rba-table--summary-change">
                <caption class="visually-hidden">Ringkasan RBA sebelum dan sesudah perubahan tahun anggaran {{ $tahun }}.</caption>
                <colgroup><col class="rba-col-code"><col><col class="rba-col-amount"><col class="rba-col-amount"><col class="rba-col-amount"></colgroup>
                <thead><tr><th scope="col">Kode Rekening</th><th scope="col">Uraian</th><th scope="col" class="text-end">Sebelum Perubahan (Rp)</th><th scope="col" class="text-end rba-after">Setelah Perubahan (Rp)</th><th scope="col" class="text-end">Tambah/Kurang (Rp)</th></tr></thead>
                <tbody>
                    @if($pendapatan['grouped']->isEmpty() && $belanja['grouped']->isEmpty() && $pembiayaan['grouped']->isEmpty())<tr><td colspan="5" class="rba-empty"><i class="ri-file-list-3-line" aria-hidden="true"></i><p class="fw-semibold text-body-emphasis mb-1">Belum ada data ringkasan RBA.</p><p class="small mb-0">Ringkasan akan tampil setelah rencana anggaran ditambahkan.</p></td></tr>@endif
                    @foreach($ringkasanSections as $section)
                        @php
                            $sectionBefore = array_sum(array_column($section['groups'], 'jumlah_sebelum'));
                            $sectionAfter = array_sum(array_column($section['groups'], 'jumlah_setelah'));
                        @endphp
                        <tr class="rba-group rba-group--{{ $section['tone'] }}"><th scope="row">{{ $section['kode'] }}</th><td><div class="d-flex align-items-center gap-2"><i class="ri-folder-2-line" aria-hidden="true"></i>{{ $section['label'] }}</div></td><td class="text-end rba-amount">{{ number_format($sectionBefore, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($sectionAfter, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($sectionAfter - $sectionBefore, 0, ',', '.') }}</td></tr>
                        @foreach($section['groups'] as $prefix2 => $group)
                            <tr class="rba-section"><th scope="row">{{ $prefix2 }}</th><td colspan="4">{{ $group['uraian'] }}</td></tr>
                            @foreach($group['children'] as $prefix3 => $data)
                                @php $selisih = $data['jumlah_setelah'] - $data['jumlah_sebelum']; @endphp
                                <tr class="rba-item"><td><span class="rba-summary-code">{{ $prefix3 }}</span></td><td class="rba-summary-description">{{ $data['uraian'] }}</td><td class="text-end rba-amount">{{ number_format($data['jumlah_sebelum'], 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($data['jumlah_setelah'], 0, ',', '.') }}</td><td class="text-end rba-amount {{ $selisih > 0 ? 'rba-delta-positive' : ($selisih < 0 ? 'rba-delta-negative' : '') }}">{{ number_format($selisih, 0, ',', '.') }}</td></tr>
                            @endforeach
                            <tr class="rba-subtotal"><th scope="row" colspan="2" class="text-end">Jumlah {{ $group['uraian'] }}</th><td class="text-end rba-amount">{{ number_format($group['jumlah_sebelum'], 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($group['jumlah_setelah'], 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($group['jumlah_setelah'] - $group['jumlah_sebelum'], 0, ',', '.') }}</td></tr>
                        @endforeach
                        @if($section['kode'] === '5')
                            <tr class="rba-subtotal"><th scope="row" colspan="2" class="text-end">Total Belanja</th><td class="text-end rba-amount">{{ number_format($totalBelanjaSebelum, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($totalBelanjaSetelah, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($totalBelanjaSetelah - $totalBelanjaSebelum, 0, ',', '.') }}</td></tr>
                            <tr class="rba-summary-balance {{ $surplusDefisitSetelah < 0 ? 'rba-summary-balance--negative' : '' }}"><th scope="row" colspan="2" class="text-end">SURPLUS/ DEFISIT</th><td class="text-end rba-amount">{{ number_format($surplusDefisitSebelum, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($surplusDefisitSetelah, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($surplusDefisitSetelah - $surplusDefisitSebelum, 0, ',', '.') }}</td></tr>
                        @endif
                    @endforeach
                </tbody>
                <tfoot>
                    @foreach([['Pembiayaan Neto', $pembiayaanNettoSebelum, $pembiayaanNettoSetelah], ['Sisa Lebih Pembiayaan Anggaran Tahun Berkenaan (SiLPA)', $silpaSebelum, $silpaSetelah]] as [$label, $before, $after])
                        <tr @class(['rba-summary-grand-total' => $loop->last])><th scope="row" colspan="2">{{ $label }}</th><td class="text-end rba-amount">{{ number_format($before, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($after, 0, ',', '.') }}</td><td class="text-end rba-amount">{{ number_format($after - $before, 0, ',', '.') }}</td></tr>
                    @endforeach
                </tfoot>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
