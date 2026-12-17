@extends('layouts.vertical', ['title' => 'Pengembalian Pendapatan', 'subTitle' => 'Pendapatan'])

@php \Carbon\Carbon::setLocale('id'); @endphp
@section('css')
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .card,
            .card * {
                visibility: visible;
            }
            .card {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            button {
                display: none;
            }
            table {
                font-size: 12px;
            }
        }
    </style>
@endsection

@section('body')
    <body data-sidebar="dark">
@endsection

@section('content')
    @php
        $bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $kodeRekeningOptions = $kodeRekeningOptions ?? app(\App\Support\ReferensiPendapatan::class)->pendapatanRekening();
        $rekeningOptions = $rekeningOptions ?? [];
        $penerimaanOptions = $penerimaanOptions ?? collect();
        $tahunAktif = $tahun ?? \App\Support\TahunAnggaran::selected();
        $defaultTanggal = $defaultTanggal ?? sprintf('%04d-01-01', $tahunAktif);
        $defaultNomor = $defaultNomor ?? '';
        $nomorMeta = $nomorMeta ?? ['seq' => 1, 'unit_code' => '999900000000', 'tahun' => $tahunAktif];
        $oldRincian = old('rincian');
        if (!is_array($oldRincian) || empty($oldRincian)) {
            $oldRincian = [['kode_rekening' => '', 'uraian' => '', 'jumlah' => '']];
        }
        $formActionDefault = route('pengembalian.store');
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body pb-0">
                    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
                        <div>
                            <button type="button" class="btn btn-primary" id="btnTambahPengembalian">
                                <i class="fas fa-plus"></i> Tambah Pengembalian
                            </button>
                        </div>

                        <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end">
                            @if ($isDinkes ?? false)
                                <div class="col-md-auto">
                                    <label for="unit_blud_id" class="form-label mb-1"><strong>Unit BLUD</strong></label>
                                    <select name="unit_blud_id" id="unit_blud_id" class="form-select">
                                        <option value="">-- Semua Unit BLUD --</option>
                                        @foreach (($unitBluds ?? []) as $unit)
                                            <option value="{{ $unit->id }}" @selected((string) ($selectedUnitBludId ?? '') === (string) $unit->id)>
                                                {{ $unit->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="col-md-auto">
                                <label for="periode" class="form-label mb-1"><strong>Pilih Periode</strong></label>
                                <select name="periode" id="periode" class="form-select">
                                    <option value="">-- Pilih Bulan --</option>
                                    @foreach ($bulanList as $bulan)
                                        <option value="{{ $bulan }}" @selected($selectedPeriode === $bulan)>
                                            {{ $bulan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-auto">
                                <button type="submit" class="btn btn-primary">Cari</button>
                                <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Nomor</th>
                                    @if ($isDinkes ?? false)
                                        <th>BLUD</th>
                                    @endif
                                    <th>Bukti Asal &amp; Rekening</th>
                                    <th>Dikembalikan Kepada</th>
                                    <th>Rincian Kode Rekening</th>
                                    <th class="text-end">Total Jumlah</th>
                                    <th style="width: 110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pengembalians as $item)
                                    @php
                                        $rincianItems = $item->rincians->isNotEmpty()
                                            ? $item->rincians->map(fn ($r) => [
                                                'kode_rekening' => $r->kode_rekening,
                                                'uraian' => $r->uraian,
                                                'jumlah' => (string) ((float) $r->jumlah),
                                            ])->values()->all()
                                            : [[
                                                'kode_rekening' => optional($item->penerimaan)->kode_rekening ?? '',
                                                'uraian' => $item->alasan ?? $item->peruntukan ?? '',
                                                'jumlah' => (string) ((float) $item->jumlah),
                                            ]];

                                        $dibayarDariValue = $item->rekening_blud_id
                                            ? 'id:' . $item->rekening_blud_id
                                            : ($item->dibayar_dari_rekening ? 'jenis:' . $item->dibayar_dari_rekening : '');

                                        $editPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('pengembalian.update', $item->id),
                                            'tanggal' => $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') : $defaultTanggal,
                                            'nomor' => $item->nomor,
                                            'penerimaan_id' => $item->penerimaan_id ? (string) $item->penerimaan_id : '',
                                            'dibayar_dari' => $dibayarDariValue,
                                            'dibayar_dari_label' => $item->dibayar_dari_rekening,
                                            'unit_blud_id' => $item->unit_blud_id ? (string) $item->unit_blud_id : '',
                                            'pihak_ketiga' => $item->pihak_ketiga,
                                            'rekening_penerima' => $item->rekening_penerima ?? '',
                                            'alasan' => $item->alasan ?? $item->peruntukan ?? '',
                                            'rincian' => $rincianItems,
                                        ];
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                        <td class="text-nowrap"><code>{{ $item->nomor ?: '-' }}</code></td>
                                        @if ($isDinkes ?? false)
                                            <td>{{ optional($item->unitBlud)->nama ?? '-' }}</td>
                                        @endif
                                        <td>
                                            <div>
                                                <small class="text-muted">Bukti Asal:</small>
                                                @if ($item->penerimaan)
                                                    TBP {{ $item->penerimaan->nomor_tbp ?: ($item->penerimaan->nomor_terima ?: '-') }}
                                                @else
                                                    <span class="text-muted">Tanpa bukti asal</span>
                                                @endif
                                            </div>
                                            <div>
                                                <small class="text-muted">Rekening:</small>
                                                {{ optional($item->rekeningBlud)->jenis ? $item->rekeningBlud->jenis . ' — ' . $item->rekeningBlud->nama_bank . ' (' . $item->rekeningBlud->nomor_rekening . ')' : ($item->dibayar_dari_rekening ?: '-') }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-medium">{{ $item->pihak_ketiga }}</div>
                                            @if ($item->rekening_penerima)
                                                <div class="small text-muted">{{ $item->rekening_penerima }}</div>
                                            @endif
                                            @if ($item->alasan ?: $item->peruntukan)
                                                <div class="small text-body-secondary mt-1">{{ $item->alasan ?: $item->peruntukan }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @foreach ($rincianItems as $rRow)
                                                <div class="small">
                                                    <code>{{ $rRow['kode_rekening'] ?: '-' }}</code>
                                                    @if (!empty($rRow['uraian']))
                                                        — {{ $rRow['uraian'] }}
                                                    @endif
                                                    <span class="fw-semibold">(Rp {{ number_format((float) ($rRow['jumlah'] ?: 0), 0, ',', '.') }})</span>
                                                </div>
                                            @endforeach
                                        </td>
                                        <td class="text-end text-nowrap fw-semibold">Rp {{ number_format((float) $item->jumlah, 0, ',', '.') }}</td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button type="button"
                                                    class="btn btn-sm btn-warning edit-pengembalian-btn"
                                                    data-record='@json($editPayload)'>
                                                    <i class="ri-edit-box-line"></i>
                                                </button>

                                                <form action="{{ route('pengembalian.destroy', $item->id) }}" method="POST" data-confirm-delete data-confirm-message="Yakin ingin menghapus pengembalian ini?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="ri-delete-bin-2-line"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ ($isDinkes ?? false) ? 8 : 7 }}" class="text-center">Data pengembalian pada periode ini tidak ditemukan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 d-flex justify-content-center">
                        {{ $pengembalians->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('modal')
    @php
        $kodeRekeningOptions = $kodeRekeningOptions ?? app(\App\Support\ReferensiPendapatan::class)->pendapatanRekening();
        $rekeningOptions = $rekeningOptions ?? [];
        $penerimaanOptions = $penerimaanOptions ?? collect();
        $tahunAktif = $tahun ?? \App\Support\TahunAnggaran::selected();
        $defaultTanggal = $defaultTanggal ?? sprintf('%04d-01-01', $tahunAktif);
        $defaultNomor = $defaultNomor ?? '';
        $oldRincian = old('rincian');
        if (!is_array($oldRincian) || empty($oldRincian)) {
            $oldRincian = [['kode_rekening' => '', 'uraian' => '', 'jumlah' => '']];
        }
        $formActionDefault = route('pengembalian.store');
    @endphp
    {{-- Modal Tambah / Edit Pengembalian Pendapatan --}}
    <div class="modal fade"
        id="modalPengembalian"
        tabindex="-1"
        aria-labelledby="modalPengembalianLabel"
        aria-hidden="true"
        data-open-on-load="{{ $errors->any() ? '1' : '0' }}">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="pengembalian-form"
                    action="{{ old('_form_action', $formActionDefault) }}"
                    method="POST"
                    data-store-url="{{ route('pengembalian.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="pengembalian-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_form_action" id="pengembalian-form-action" value="{{ old('_form_action', $formActionDefault) }}">
                    <input type="hidden" name="_form_method" id="pengembalian-form-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_editing_id" id="pengembalian-editing-id" value="{{ old('_editing_id', '') }}">

                    <div class="modal-header">
                        <h5 class="modal-title" id="modalPengembalianLabel">
                            {{ old('_editing_id') ? 'Edit Pengembalian Pendapatan' : 'Tambah Pengembalian Pendapatan' }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        @if ($errors->any())
                            <div class="alert alert-danger" id="pengembalian-errors">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row g-3">
                            @if ($isDinkes ?? false)
                                <div class="col-12">
                                    <label for="pengembalian-unit-blud" class="form-label">Unit BLUD</label>
                                    <select name="unit_blud_id" id="pengembalian-unit-blud" class="form-select">
                                        <option value="">-- Otomatis dari Bukti Asal / Rekening --</option>
                                        @foreach (($unitBluds ?? []) as $unit)
                                            <option value="{{ $unit->id }}" @selected((string) old('unit_blud_id', $selectedUnitBludId ?? '') === (string) $unit->id)>
                                                {{ $unit->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="col-md-6">
                                <label for="pengembalian-tanggal" class="form-label">Tanggal Pengembalian</label>
                                <input type="date"
                                    class="form-control"
                                    id="pengembalian-tanggal"
                                    name="tanggal"
                                    value="{{ old('tanggal', $defaultTanggal) }}"
                                    min="{{ $tahunAktif }}-01-01"
                                    max="{{ $tahunAktif }}-12-31"
                                    required>
                            </div>

                            <div class="col-md-6">
                                <label for="pengembalian-nomor" class="form-label">Nomor</label>
                                <input type="text"
                                    class="form-control"
                                    id="pengembalian-nomor"
                                    name="nomor"
                                    maxlength="100"
                                    value="{{ old('nomor', $defaultNomor) }}"
                                    required>
                            </div>

                            <div class="col-md-6">
                                <label for="pengembalian-penerimaan" class="form-label">Bukti Penerimaan Asal (opsional)</label>
                                <select name="penerimaan_id" id="pengembalian-penerimaan" class="form-select">
                                    <option value="">-- Tanpa bukti asal --</option>
                                    @foreach ($penerimaanOptions as $opt)
                                        <option value="{{ $opt['id'] }}"
                                            data-kode-rekening="{{ $opt['kode_rekening'] }}"
                                            data-uraian="{{ $opt['uraian'] }}"
                                            data-sisa="{{ $opt['sisa'] }}"
                                            @selected((string) old('penerimaan_id') === (string) $opt['id'])>
                                            {{ $opt['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="pengembalian-rekening" class="form-label">Dibayar dari Rekening</label>
                                <select name="dibayar_dari" id="pengembalian-rekening" class="form-select" required>
                                    <option value="">-- Pilih rekening --</option>
                                    @foreach ($rekeningOptions as $rekOpt)
                                        <option value="{{ $rekOpt['value'] }}"
                                            @selected(old('dibayar_dari') === $rekOpt['value'])>
                                            {{ $rekOpt['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="pengembalian-pihak-ketiga" class="form-label">Dikembalikan Kepada</label>
                                <input type="text"
                                    class="form-control"
                                    id="pengembalian-pihak-ketiga"
                                    name="pihak_ketiga"
                                    maxlength="255"
                                    value="{{ old('pihak_ketiga') }}"
                                    required>
                            </div>

                            <div class="col-md-6">
                                <label for="pengembalian-rekening-penerima" class="form-label">Bank / No. Rekening Penerima (bila transfer)</label>
                                <input type="text"
                                    class="form-control"
                                    id="pengembalian-rekening-penerima"
                                    name="rekening_penerima"
                                    maxlength="255"
                                    value="{{ old('rekening_penerima') }}">
                            </div>

                            <div class="col-12">
                                <label for="pengembalian-alasan" class="form-label">Alasan Pengembalian</label>
                                <textarea class="form-control"
                                    id="pengembalian-alasan"
                                    name="alasan"
                                    rows="3"
                                    maxlength="1000"
                                    required>{{ old('alasan') }}</textarea>
                            </div>

                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label mb-0 fw-semibold">Rincian per Kode Rekening Pendapatan</label>
                                    <button type="button" class="btn btn-success btn-sm" id="add-rincian-row">
                                        <i class="ri-add-circle-line me-1"></i> Tambah baris
                                    </button>
                                </div>

                                <div id="rincian-rows">
                                    @foreach ($oldRincian as $idx => $rRow)
                                        @php
                                            $selectedKode = (string) ($rRow['kode_rekening'] ?? '');
                                            $knownKode = collect($kodeRekeningOptions)->contains('kode_rek', $selectedKode);
                                        @endphp
                                        <div class="rincian-row row g-2 align-items-center mb-2" data-index="{{ $idx }}">
                                            <div class="col-md-5">
                                                <select name="rincian[{{ $idx }}][kode_rekening]" class="form-select rincian-kode" required>
                                                    <option value="">-- Kode rekening --</option>
                                                    @foreach ($kodeRekeningOptions as $rek)
                                                        <option value="{{ $rek['kode_rek'] }}" @selected($selectedKode === $rek['kode_rek'])>
                                                            {{ $rek['kode_rek'] }} — {{ $rek['uraian'] }}
                                                        </option>
                                                    @endforeach
                                                    @if ($selectedKode !== '' && !$knownKode)
                                                        <option value="{{ $selectedKode }}" selected>{{ $selectedKode }} (Kode Lama)</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <input type="text"
                                                    name="rincian[{{ $idx }}][uraian]"
                                                    class="form-control rincian-uraian"
                                                    maxlength="255"
                                                    placeholder="Uraian (opsional)"
                                                    value="{{ $rRow['uraian'] ?? '' }}">
                                            </div>
                                            <div class="col-md-2">
                                                <input type="text"
                                                    name="rincian[{{ $idx }}][jumlah]"
                                                    class="form-control rincian-jumlah"
                                                    inputmode="decimal"
                                                    placeholder="Jumlah"
                                                    value="{{ $rRow['jumlah'] ?? '' }}"
                                                    required>
                                            </div>
                                            <div class="col-md-1 text-end">
                                                <button type="button" class="btn btn-link text-dark text-decoration-none px-2 fs-5 remove-rincian-row" title="Hapus baris">&times;</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <small class="text-muted d-block mt-1">
                                    Jumlah per kode rekening tidak boleh melebihi realisasi pendapatannya s.d. tanggal pengembalian (dan sisa bukti asal bila dipilih).
                                    Pengembalian pendapatan tahun lalu dicatat lewat Jurnal Penyesuaian.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-link text-dark text-decoration-none" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info text-white">
                            <i class="ri-check-line me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <template id="rincian-row-template">
        <div class="rincian-row row g-2 align-items-center mb-2" data-index="__INDEX__">
            <div class="col-md-5">
                <select name="rincian[__INDEX__][kode_rekening]" class="form-select rincian-kode" required>
                    <option value="">-- Kode rekening --</option>
                    @foreach ($kodeRekeningOptions as $rek)
                        <option value="{{ $rek['kode_rek'] }}">{{ $rek['kode_rek'] }} — {{ $rek['uraian'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <input type="text"
                    name="rincian[__INDEX__][uraian]"
                    class="form-control rincian-uraian"
                    maxlength="255"
                    placeholder="Uraian (opsional)">
            </div>
            <div class="col-md-2">
                <input type="text"
                    name="rincian[__INDEX__][jumlah]"
                    class="form-control rincian-jumlah"
                    inputmode="decimal"
                    placeholder="Jumlah"
                    required>
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-link text-dark text-decoration-none px-2 fs-5 remove-rincian-row" title="Hapus baris">&times;</button>
            </div>
        </div>
    </template>
@endsection

@section('script')
    <script>
        (function () {
            'use strict';

            const modalEl = document.getElementById('modalPengembalian');
            const modalLabel = document.getElementById('modalPengembalianLabel');
            const form = document.getElementById('pengembalian-form');
            const methodInput = document.getElementById('pengembalian-method');
            const formActionHidden = document.getElementById('pengembalian-form-action');
            const formMethodHidden = document.getElementById('pengembalian-form-method');
            const editingIdInput = document.getElementById('pengembalian-editing-id');

            const tanggalInput = document.getElementById('pengembalian-tanggal');
            const nomorInput = document.getElementById('pengembalian-nomor');
            const penerimaanSelect = document.getElementById('pengembalian-penerimaan');
            const rekeningSelect = document.getElementById('pengembalian-rekening');
            const unitBludSelect = document.getElementById('pengembalian-unit-blud');
            const pihakKetigaInput = document.getElementById('pengembalian-pihak-ketiga');
            const rekeningPenerimaInput = document.getElementById('pengembalian-rekening-penerima');
            const alasanInput = document.getElementById('pengembalian-alasan');
            const rowsContainer = document.getElementById('rincian-rows');
            const rowTemplate = document.getElementById('rincian-row-template');
            const addRowBtn = document.getElementById('add-rincian-row');

            const DEFAULT_TANGGAL = @json($defaultTanggal);
            const NOMOR_META = @json($nomorMeta);
            const ROMAN_MONTHS = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            let nomorManuallyEdited = false;
            let rowCounter = rowsContainer ? rowsContainer.querySelectorAll('.rincian-row').length : 1;

            function formatRupiahDigits(value) {
                const text = String(value ?? '').trim();
                if (text === '') return '';
                const clean = text.replace(/\./g, '').replace(/[^0-9,]/g, '');
                if (clean === '') return '';
                const parts = clean.split(',');
                const intPart = parts[0].replace(/^0+(?=\d)/, '');
                const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return parts.length > 1 ? formattedInt + ',' + parts[1].slice(0, 2) : formattedInt;
            }

            function buildSuggestedNomor(dateStr) {
                if (!dateStr) return @json($defaultNomor);
                const match = String(dateStr).match(/^(\d{4})-(\d{2})-/);
                const year = match ? match[1] : String(NOMOR_META.tahun || '');
                const month = match ? parseInt(match[2], 10) : 1;
                const seq = String(NOMOR_META.seq || 1).padStart(4, '0');
                const roman = ROMAN_MONTHS[month] || 'I';
                const unitCode = NOMOR_META.unit_code || '999900000000';
                return `${seq}/PP/${roman}/${unitCode}/${year}`;
            }

            function updateRemoveButtons() {
                const rows = rowsContainer.querySelectorAll('.rincian-row');
                rows.forEach((row) => {
                    const btn = row.querySelector('.remove-rincian-row');
                    if (btn) btn.disabled = rows.length <= 1;
                });
            }

            function bindJumlahFormatter(input) {
                if (!input) return;
                if (input.value) {
                    const num = String(input.value).includes('.') && !/^\d{1,3}(\.\d{3})+$/.test(input.value)
                        ? String(input.value).replace(/\.00$/, '').replace('.', ',')
                        : input.value;
                    input.value = formatRupiahDigits(num);
                }
                input.addEventListener('input', function () {
                    this.value = formatRupiahDigits(this.value);
                });
            }

            function createRincianRow(data = {}) {
                const idx = rowCounter++;
                const html = rowTemplate.innerHTML.replace(/__INDEX__/g, String(idx));
                rowsContainer.insertAdjacentHTML('beforeend', html);
                const row = rowsContainer.lastElementChild;
                const kodeSel = row.querySelector('.rincian-kode');
                const uraianEl = row.querySelector('.rincian-uraian');
                const jumlahEl = row.querySelector('.rincian-jumlah');

                const kodeVal = String(data.kode_rekening || '');
                if (kodeVal) {
                    const exists = Array.from(kodeSel.options).some((opt) => opt.value === kodeVal);
                    if (!exists) {
                        const legacyOpt = document.createElement('option');
                        legacyOpt.value = kodeVal;
                        legacyOpt.textContent = `${kodeVal} (Kode Lama)`;
                        kodeSel.appendChild(legacyOpt);
                    }
                    kodeSel.value = kodeVal;
                }
                if (uraianEl) uraianEl.value = data.uraian || '';
                if (jumlahEl) {
                    jumlahEl.value = data.jumlah || '';
                    bindJumlahFormatter(jumlahEl);
                }
                updateRemoveButtons();
                return row;
            }

            function ensureSelectedOption(selectEl, val, label) {
                if (!selectEl || !val) return;
                const exists = Array.from(selectEl.options).some((opt) => opt.value === String(val));
                if (!exists) {
                    const opt = document.createElement('option');
                    opt.value = String(val);
                    opt.textContent = label || String(val);
                    selectEl.appendChild(opt);
                }
                selectEl.value = String(val);
            }

            function openModal(record = null) {
                const errBox = document.getElementById('pengembalian-errors');
                if (errBox) errBox.remove();

                if (record) {
                    modalLabel.textContent = 'Edit Pengembalian Pendapatan';
                    form.action = record.update_url;
                    methodInput.value = 'PUT';
                    formActionHidden.value = record.update_url;
                    formMethodHidden.value = 'PUT';
                    editingIdInput.value = String(record.id || '');
                    nomorManuallyEdited = true;

                    tanggalInput.value = record.tanggal || DEFAULT_TANGGAL;
                    nomorInput.value = record.nomor || '';
                    if (unitBludSelect) unitBludSelect.value = record.unit_blud_id || '';
                    penerimaanSelect.value = record.penerimaan_id || '';
                    ensureSelectedOption(rekeningSelect, record.dibayar_dari, record.dibayar_dari_label || record.dibayar_dari);
                    pihakKetigaInput.value = record.pihak_ketiga || '';
                    rekeningPenerimaInput.value = record.rekening_penerima || '';
                    alasanInput.value = record.alasan || '';

                    rowsContainer.innerHTML = '';
                    const rincianList = Array.isArray(record.rincian) && record.rincian.length
                        ? record.rincian
                        : [{ kode_rekening: '', uraian: '', jumlah: '' }];
                    rincianList.forEach((item) => createRincianRow(item));
                } else {
                    modalLabel.textContent = 'Tambah Pengembalian Pendapatan';
                    form.action = form.dataset.storeUrl;
                    methodInput.value = 'POST';
                    formActionHidden.value = form.dataset.storeUrl;
                    formMethodHidden.value = 'POST';
                    editingIdInput.value = '';
                    nomorManuallyEdited = false;

                    tanggalInput.value = DEFAULT_TANGGAL;
                    nomorInput.value = buildSuggestedNomor(DEFAULT_TANGGAL);
                    if (unitBludSelect) unitBludSelect.value = '';
                    penerimaanSelect.value = '';
                    rekeningSelect.value = '';
                    pihakKetigaInput.value = '';
                    rekeningPenerimaInput.value = '';
                    alasanInput.value = '';

                    rowsContainer.innerHTML = '';
                    createRincianRow();
                }

                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            rowsContainer?.querySelectorAll('.rincian-jumlah').forEach(bindJumlahFormatter);
            updateRemoveButtons();

            addRowBtn?.addEventListener('click', () => createRincianRow());

            rowsContainer?.addEventListener('click', function (e) {
                const btn = e.target.closest('.remove-rincian-row');
                if (!btn || rowsContainer.querySelectorAll('.rincian-row').length <= 1) return;
                btn.closest('.rincian-row').remove();
                updateRemoveButtons();
            });

            nomorInput?.addEventListener('input', () => {
                nomorManuallyEdited = true;
            });

            tanggalInput?.addEventListener('change', function () {
                if (!nomorManuallyEdited && !editingIdInput.value) {
                    nomorInput.value = buildSuggestedNomor(this.value);
                }
            });

            penerimaanSelect?.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                const kode = opt?.dataset?.kodeRekening || '';
                if (!kode) return;
                const firstKodeSelect = rowsContainer?.querySelector('.rincian-kode');
                if (firstKodeSelect && !firstKodeSelect.value) {
                    const hasOpt = Array.from(firstKodeSelect.options).some((o) => o.value === kode);
                    if (hasOpt) firstKodeSelect.value = kode;
                }
            });

            document.getElementById('btnTambahPengembalian')?.addEventListener('click', () => openModal(null));
            document.querySelectorAll('.edit-pengembalian-btn').forEach((btn) => {
                btn.addEventListener('click', () => openModal(JSON.parse(btn.dataset.record)));
            });

            if (modalEl?.dataset?.openOnLoad === '1') {
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }
        }());
    </script>
@endsection
