@extends('layouts.vertical', ['title' => 'BKU Penerimaan', 'subTitle' => 'Buku Kas Umum'])

@section('content')
@php
    \Carbon\Carbon::setLocale('id');
    $periodeText = $selectedPeriode ?: 'Semua Periode';
    $unitText = $selectedUnitBludName ?: 'Semua Unit BLUD';
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card h-100 mb-0">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="avatar-md bg-success-subtle rounded flex-shrink-0 d-flex align-items-center justify-content-center">
                    <i class="ri-arrow-down-circle-line fs-24 text-success"></i>
                </div>
                <div>
                    <p class="text-muted mb-1 small">Jumlah Penerimaan</p>
                    <h5 class="text-dark fw-bold mb-0">Rp {{ number_format($totalPenerimaan, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100 mb-0">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="avatar-md bg-info-subtle rounded flex-shrink-0 d-flex align-items-center justify-content-center">
                    <i class="ri-bank-line fs-24 text-info"></i>
                </div>
                <div>
                    <p class="text-muted mb-1 small">Jumlah Disetorkan</p>
                    <h5 class="text-dark fw-bold mb-0">Rp {{ number_format($totalPenyetoran, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100 mb-0">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="avatar-md bg-warning-subtle rounded flex-shrink-0 d-flex align-items-center justify-content-center">
                    <i class="ri-refund-2-line fs-24 text-warning"></i>
                </div>
                <div>
                    <p class="text-muted mb-1 small">Pengembalian</p>
                    <h5 class="text-dark fw-bold mb-0">Rp {{ number_format($totalPengembalian, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100 mb-0">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="avatar-md bg-primary-subtle rounded flex-shrink-0 d-flex align-items-center justify-content-center">
                    <i class="ri-wallet-3-line fs-24 text-primary"></i>
                </div>
                <div>
                    <p class="text-muted mb-1 small">Saldo Akhir</p>
                    <h5 class="text-dark fw-bold mb-0">Rp {{ number_format($selisih2, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('bku-penerimaan.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="filter-unit-blud" class="form-label">Unit BLUD / Puskesmas</label>
                <select id="filter-unit-blud" name="unit_blud_id" class="form-select">
                    <option value="">Semua Unit BLUD</option>
                    @foreach ($unitBluds as $unit)
                        <option value="{{ $unit->id }}" @selected((string) $selectedUnitBludId === (string) $unit->id)>
                            {{ $unit->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="filter-periode" class="form-label">Periode (Bulan)</label>
                <select id="filter-periode" name="periode" class="form-select">
                    <option value="">Semua Periode</option>
                    @foreach ($bulanList as $bulan)
                        <option value="{{ $bulan }}" @selected($selectedPeriode === $bulan)>{{ $bulan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="ri-filter-3-line me-1"></i>Terapkan
                </button>
                <a href="{{ route('bku-penerimaan.pdf', ['periode' => $selectedPeriode, 'unit_blud_id' => $selectedUnitBludId]) }}" class="btn btn-success" target="_blank">
                    <i class="ri-file-pdf-2-line me-1"></i>Unduh PDF
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="text-center mb-4">
            <h5 class="fw-bold mb-1">DINAS KESEHATAN KOTA SUKABUMI</h5>
            <h5 class="fw-bold mb-1">BUKU KAS UMUM PENERIMAAN &amp; PENYETORAN</h5>
            <h6 class="fw-bold text-muted mb-0">TAHUN ANGGARAN {{ $tahun }}</h6>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <table class="table table-borderless table-sm mb-0" style="width: auto;">
                    <tr>
                        <td class="ps-0 fw-semibold" style="width: 120px;">Unit BLUD</td>
                        <td style="width: 16px;">:</td>
                        <td class="fw-semibold">{{ $unitText }}</td>
                    </tr>
                    <tr>
                        <td class="ps-0 fw-semibold">Periode</td>
                        <td>:</td>
                        <td class="fw-semibold">{{ strtoupper($periodeText) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.875rem;">
                <thead class="table-light text-center align-middle">
                    <tr>
                        <th rowspan="2" style="min-width: 120px;">Nomor</th>
                        <th colspan="5">Penerimaan</th>
                        <th colspan="3">Penyetoran</th>
                        <th rowspan="2" style="min-width: 140px;">Keterangan</th>
                    </tr>
                    <tr>
                        <th style="min-width: 125px;">Tanggal Terima</th>
                        <th style="min-width: 135px;">Cara Pembayaran</th>
                        <th style="min-width: 150px;">Kode Rekening</th>
                        <th style="min-width: 180px;">Uraian</th>
                        <th style="min-width: 120px;">Jumlah</th>
                        <th style="min-width: 125px;">Tanggal Setor</th>
                        <th style="min-width: 135px;">No. Bukti (TBP)</th>
                        <th style="min-width: 120px;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penerimaans as $item)
                        @php
                            $tbpDisplay = $item->nomor_tbp ?: ($item->nomor_terima ?: $item->transaksis->pluck('nomor_tbp')->filter()->implode(', '));
                        @endphp
                        <tr>
                            <td>
                                <div>{{ $item->nomor_terima ?: $tbpDisplay }}</div>
                                @if(empty($selectedUnitBludId) && $item->unitBlud)
                                    <div class="small text-muted">{{ $item->unitBlud->nama }}</div>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                {{ $item->tanggal_terima ? \Carbon\Carbon::parse($item->tanggal_terima)->translatedFormat('d F Y') : '' }}
                            </td>
                            <td>{{ $item->cara_pembayaran }}</td>
                            <td class="text-nowrap"><code>{{ $item->kode_rekening }}</code></td>
                            <td>{{ $item->uraian }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>

                            <td class="text-center text-nowrap">
                                {{ $item->tanggal_setor ? \Carbon\Carbon::parse($item->tanggal_setor)->translatedFormat('d F Y') : '' }}
                            </td>
                            <td>{{ $tbpDisplay }}</td>
                            <td class="text-end text-nowrap">
                                {{ $item->tanggal_setor ? 'Rp ' . number_format($item->jumlah, 0, ',', '.') : '' }}
                            </td>
                            <td></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Tidak ada data penerimaan untuk filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
