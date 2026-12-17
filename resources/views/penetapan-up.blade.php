@extends('layouts.vertical', ['title' => 'Penetapan UP', 'subTitle' => 'UP'])

@section('css')
    <style>
        .penetapan-method-card {
            cursor: pointer;
            transition: all .15s ease;
            border: 1.5px solid var(--bs-border-color);
        }
        .penetapan-method-card.active {
            border-color: var(--bs-primary);
            background-color: rgba(var(--bs-primary-rgb), 0.06);
        }
        .penetapan-kpi-box {
            background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.08), rgba(var(--bs-info-rgb), 0.08));
            border: 1px solid rgba(var(--bs-primary-rgb), 0.22);
        }
        .penetapan-table-scroll {
            max-height: 430px;
            overflow-y: auto;
        }
        .penetapan-table-scroll thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }
    </style>
@endsection

@section('content')
    @php
        $metodePagu = \App\Models\PenetapanUp::METODE_PAGU;
        $metodeRencana = \App\Models\PenetapanUp::METODE_RENCANA;
    @endphp

    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3">
        @if ($unitBlud)
            <span class="badge bg-primary-subtle text-primary fs-6 px-3 py-2">
                <i class="ri-hospital-line me-1"></i> {{ $unitBlud->nama }}
            </span>
        @endif
        <a href="{{ route('pencairan-up.index') }}" class="btn btn-outline-secondary">
            <i class="ri-arrow-left-line me-1"></i> Kembali ke Pencairan UP
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if ($isDinkes)
        <div class="card mb-3">
            <div class="card-body py-2">
                <form method="GET" action="{{ route('penetapan-up.index') }}" class="row g-2 align-items-center">
                    <div class="col-auto">
                        <label for="filter_unit_blud_id" class="col-form-label fw-semibold">Unit BLUD:</label>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <select name="unit_blud_id" id="filter_unit_blud_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($unitBluds as $unitOption)
                                <option value="{{ $unitOption->id }}" @selected($unitBlud && $unitBlud->id === $unitOption->id)>
                                    {{ $unitOption->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <form id="penetapan-up-form" method="POST" action="{{ route('penetapan-up.store') }}">
        @csrf
        @if ($unitBlud)
            <input type="hidden" name="unit_blud_id" value="{{ $unitBlud->id }}">
        @endif

        <div class="row g-4">
            {{-- 1. Metode Penetapan --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0"><i class="ri-equalizer-line me-1 text-primary"></i> 1. Metode Penetapan</h5>
                        <span class="badge bg-light text-dark border">TA {{ $tahun }}</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="penetapan-method-card rounded p-3 d-block h-100 {{ $metode === $metodePagu ? 'active' : '' }}" data-method-card="{{ $metodePagu }}">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input method-radio" type="radio" name="metode" value="{{ $metodePagu }}" @checked($metode === $metodePagu)>
                                        <span class="form-check-label fw-semibold">Berdasarkan Pagu Anggaran</span>
                                    </div>
                                    <div class="small text-muted ps-4">
                                        Menggunakan batas maksimal berjenjang berdasarkan total pagu belanja BLUD.
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="penetapan-method-card rounded p-3 d-block h-100 {{ $metode === $metodeRencana ? 'active' : '' }}" data-method-card="{{ $metodeRencana }}">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input method-radio" type="radio" name="metode" value="{{ $metodeRencana }}" @checked($metode === $metodeRencana)>
                                        <span class="form-check-label fw-semibold">Berdasarkan Rencana Pembayaran UP/GU</span>
                                    </div>
                                    <div class="small text-muted ps-4">
                                        Total anggaran belanja bermetode UP/GU dibagi rencana frekuensi penggantian.
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div id="frekuensi-wrap" class="row g-2 align-items-center border-top pt-3 mb-2" @if($metode !== $metodeRencana) hidden @endif>
                            <div class="col-md-4">
                                <label for="frekuensi-penggantian" class="form-label fw-semibold mb-1">Rencana Penggantian UP (kali)</label>
                                <input type="number"
                                    id="frekuensi-penggantian"
                                    name="frekuensi_penggantian"
                                    class="form-control"
                                    min="1"
                                    max="365"
                                    value="{{ $frekuensi }}">
                            </div>
                            <div class="col-md-8">
                                <div class="small text-muted pt-md-4">
                                    Rumus: <code>Total Belanja UP/GU ÷ Rencana Penggantian UP</code>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info py-2 px-3 mb-0 small" id="method-hint-box">
                            @if ($metode === $metodeRencana)
                                Besaran UP maksimal = total anggaran rincian belanja bermetode bayar UP/GU ÷ jumlah rencana penggantian UP.
                            @else
                                UP maksimal Rp 50.000.000 untuk pagu s.d. Rp 500.000.000; Rp 75.000.000 untuk pagu di atas Rp 500.000.000 s.d. Rp 1.000.000.000; Rp 100.000.000 untuk pagu di atas Rp 1.000.000.000.
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Tabel Anggaran Belanja & Pemetaan UP/GU vs LS --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="card-title mb-0"><i class="ri-list-check-2 me-1 text-primary"></i> 2. Rincian Anggaran Belanja BLUD</h5>
                            <small class="text-muted">Pilih rencana metode pembayaran (<code>UP/GU</code> / <code>LS</code>) atau isi nominal UP/GU per kode rekening.</small>
                        </div>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-primary" id="btn-set-all-upgu">Semua UP/GU</button>
                            <button type="button" class="btn btn-outline-secondary" id="btn-set-default-split">Pegawai &amp; Modal = LS</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive penetapan-table-scroll">
                            <table class="table table-hover table-bordered align-middle mb-0" id="tabel-anggaran-up">
                                <thead class="table-dark">
                                    <tr>
                                        <th style="width: 52px;" class="text-center">No</th>
                                        <th style="width: 175px;">Kode Rekening</th>
                                        <th>Uraian</th>
                                        <th style="width: 125px;" class="text-center">Metode</th>
                                        <th style="width: 230px; min-width: 210px;" class="text-end">UP/GU (Rp)</th>
                                        <th style="width: 170px;" class="text-end">LS (Rp)</th>
                                        <th style="width: 175px;" class="text-end">Total Anggaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($belanjaRows as $idx => $row)
                                        @php
                                            $kode = $row['kode_rek'];
                                        @endphp
                                        <tr data-kode="{{ $kode }}" data-total="{{ $row['total_anggaran'] }}">
                                            <td class="text-center">{{ $idx + 1 }}</td>
                                            <td class="text-nowrap"><code>{{ $kode }}</code></td>
                                            <td>{{ $row['uraian'] }}</td>
                                            <td class="text-center">
                                                <select name="alokasi[{{ $kode }}][mode]" class="form-select form-select-sm row-mode-select" style="min-width: 105px;">
                                                    <option value="UP/GU" @selected($row['mode'] === 'UP/GU')>UP/GU</option>
                                                    <option value="LS" @selected($row['mode'] === 'LS')>LS</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text"
                                                    name="alokasi[{{ $kode }}][up_gu]"
                                                    class="form-control form-control-sm text-end row-upgu-input"
                                                    style="min-width: 190px;"
                                                    inputmode="decimal"
                                                    value="{{ number_format($row['up_gu'], 0, ',', '.') }}">
                                            </td>
                                            <td class="text-end text-nowrap row-ls-display">
                                                Rp {{ number_format($row['ls'], 0, ',', '.') }}
                                            </td>
                                            <td class="text-end text-nowrap fw-semibold">
                                                Rp {{ number_format($row['total_anggaran'], 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                Belum ada anggaran belanja BLUD tahun {{ $tahun }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Ringkasan Perhitungan & Keputusan SK --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ri-file-shield-2-line me-1 text-primary"></i> 3. Ringkasan &amp; Keputusan Penetapan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-4 align-items-start">
                            <div class="col-lg-6">
                                <div class="penetapan-kpi-box rounded p-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                                        <span class="text-muted small fw-semibold text-uppercase">Besaran UP Ditetapkan</span>
                                        @if ($saved)
                                            <span class="badge bg-success-subtle text-success">Tersimpan</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">Draft</span>
                                        @endif
                                    </div>
                                    <div class="fs-2 fw-bold text-primary mb-1" id="kpi-besaran-up">
                                        Rp {{ number_format($besaranUp, 0, ',', '.') }}
                                    </div>
                                    <div class="small fst-italic text-body-secondary" id="kpi-terbilang">
                                        {{ $besaranUp > 0 ? trim(terbilangRupiah((int) round($besaranUp))) : 'Nol Rupiah' }}
                                    </div>
                                </div>

                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="text-muted">Total Belanja BLUD</td>
                                        <td class="text-end fw-semibold" id="sum-total-belanja">Rp {{ number_format($totalBelanja, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr class="rencana-only-row" @if($metode !== $metodeRencana) hidden @endif>
                                        <td class="text-muted">Rencana Pembayaran LS</td>
                                        <td class="text-end fw-semibold" id="sum-total-ls">Rp {{ number_format($totalLs, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr class="rencana-only-row" @if($metode !== $metodeRencana) hidden @endif>
                                        <td class="text-muted">Rencana Pembayaran UP/GU</td>
                                        <td class="text-end fw-semibold" id="sum-total-upgu">Rp {{ number_format($totalUpGu, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr class="rencana-only-row" @if($metode !== $metodeRencana) hidden @endif>
                                        <td class="text-muted">Rencana Penggantian UP</td>
                                        <td class="text-end fw-semibold" id="sum-frekuensi">&divide; {{ $frekuensi }} kali</td>
                                    </tr>
                                    <tr class="border-top">
                                        <td class="fw-semibold pt-2" id="label-batas-maksimal">
                                            {{ $metode === $metodeRencana ? 'Hasil Perhitungan (maksimal)' : 'Batas Maksimal UP sesuai Pagu' }}
                                        </td>
                                        <td class="text-end fw-bold text-success pt-2" id="sum-batas-maksimal">Rp {{ number_format($batasAktif, 0, ',', '.') }}</td>
                                    </tr>
                                </table>
                            </div>

                            <div class="col-lg-6">
                                <div class="mb-3">
                                    <label for="besaran-up-input" class="form-label fw-semibold">Besaran UP yang Ditetapkan (Rp)</label>
                                    <input type="text"
                                        id="besaran-up-input"
                                        name="besaran_up"
                                        class="form-control form-control-lg fw-bold"
                                        inputmode="decimal"
                                        value="{{ number_format($besaranUp, 0, ',', '.') }}"
                                        required>
                                </div>

                                <div class="row g-2 mb-4">
                                    <div class="col-md-7">
                                        <label for="no-sk-input" class="form-label fw-semibold">Nomor SK</label>
                                        <input type="text"
                                            id="no-sk-input"
                                            name="no_sk"
                                            class="form-control"
                                            maxlength="150"
                                            placeholder="Nomor keputusan..."
                                            value="{{ old('no_sk', $saved?->no_sk ?? '') }}">
                                    </div>
                                    <div class="col-md-5">
                                        <label for="tanggal-sk-input" class="form-label fw-semibold">Tanggal SK</label>
                                        <input type="date"
                                            id="tanggal-sk-input"
                                            name="tanggal_sk"
                                            class="form-control"
                                            value="{{ old('tanggal_sk', $saved?->tanggal_sk?->format('Y-m-d') ?? '') }}">
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    <a href="{{ route('penetapan-up.template-sk') }}"
                                        id="btn-unduh-template-sk"
                                        class="btn btn-outline-secondary">
                                        <i class="ri-download-2-line me-1"></i> Unduh Template SK
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="ri-check-line me-1"></i> Simpan Penetapan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@section('script')
    <script>
        (function () {
            'use strict';

            const METODE_PAGU = @json($metodePagu);
            const METODE_RENCANA = @json($metodeRencana);
            const UNIT_ID = @json($unitBlud?->id);
            const BASE_SK_URL = @json(route('penetapan-up.template-sk'));
            const HINT_PAGU = 'UP maksimal Rp 50.000.000 untuk pagu s.d. Rp 500.000.000; Rp 75.000.000 untuk pagu di atas Rp 500.000.000 s.d. Rp 1.000.000.000; Rp 100.000.000 untuk pagu di atas Rp 1.000.000.000.';
            const HINT_RENCANA = 'Besaran UP maksimal = total anggaran rincian belanja bermetode bayar UP/GU ÷ jumlah rencana penggantian UP.';

            const form = document.getElementById('penetapan-up-form');
            const methodRadios = document.querySelectorAll('.method-radio');
            const methodCards = document.querySelectorAll('[data-method-card]');
            const frekuensiWrap = document.getElementById('frekuensi-wrap');
            const frekuensiInput = document.getElementById('frekuensi-penggantian');
            const hintBox = document.getElementById('method-hint-box');
            const rencanaOnlyRows = document.querySelectorAll('.rencana-only-row');
            const labelBatas = document.getElementById('label-batas-maksimal');

            const sumTotalBelanjaEl = document.getElementById('sum-total-belanja');
            const sumTotalLsEl = document.getElementById('sum-total-ls');
            const sumTotalUpGuEl = document.getElementById('sum-total-upgu');
            const sumFrekuensiEl = document.getElementById('sum-frekuensi');
            const sumBatasEl = document.getElementById('sum-batas-maksimal');
            const kpiBesaranEl = document.getElementById('kpi-besaran-up');
            const kpiTerbilangEl = document.getElementById('kpi-terbilang');

            const besaranInput = document.getElementById('besaran-up-input');
            const noSkInput = document.getElementById('no-sk-input');
            const tanggalSkInput = document.getElementById('tanggal-sk-input');
            const btnUnduhSk = document.getElementById('btn-unduh-template-sk');
            const tableRows = Array.from(document.querySelectorAll('#tabel-anggaran-up tbody tr[data-kode]'));

            let besaranEditedManually = false;

            function parseIdMoney(val) {
                const str = String(val ?? '').trim();
                if (!str) return 0;
                const normalized = str.replace(/\./g, '').replace(',', '.').replace(/[^0-9.]/g, '');
                const num = parseFloat(normalized);
                return Number.isFinite(num) ? num : 0;
            }

            function formatIdMoney(num) {
                const clean = Math.max(0, Math.round(Number(num) || 0));
                return clean.toLocaleString('id-ID');
            }

            function terbilangInt(n) {
                n = Math.floor(Math.max(0, n));
                const baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
                if (n === 0) return '';
                if (n < 12) return baca[n];
                if (n < 20) return terbilangInt(n - 10) + ' Belas';
                if (n < 100) return (terbilangInt(Math.floor(n / 10)) + ' Puluh ' + terbilangInt(n % 10)).trim();
                if (n < 200) return ('Seratus ' + terbilangInt(n - 100)).trim();
                if (n < 1000) return (terbilangInt(Math.floor(n / 100)) + ' Ratus ' + terbilangInt(n % 100)).trim();
                if (n < 2000) return ('Seribu ' + terbilangInt(n - 1000)).trim();
                if (n < 1000000) return (terbilangInt(Math.floor(n / 1000)) + ' Ribu ' + terbilangInt(n % 1000)).trim();
                if (n < 1000000000) return (terbilangInt(Math.floor(n / 1000000)) + ' Juta ' + terbilangInt(n % 1000000)).trim();
                if (n < 1000000000000) return (terbilangInt(Math.floor(n / 1000000000)) + ' Miliar ' + terbilangInt(n % 1000000000)).trim();
                return (terbilangInt(Math.floor(n / 1000000000000)) + ' Triliun ' + terbilangInt(n % 1000000000000)).trim();
            }

            function terbilangRupiahJs(num) {
                const whole = Math.floor(Math.max(0, Number(num) || 0));
                return whole === 0 ? 'Nol Rupiah' : `${terbilangInt(whole)} Rupiah`;
            }

            function getActiveMethod() {
                const checked = Array.from(methodRadios).find(r => r.checked);
                return checked ? checked.value : METODE_PAGU;
            }

            function batasPagu(totalBelanja) {
                if (totalBelanja <= 500000000) return 50000000;
                if (totalBelanja <= 1000000000) return 75000000;
                return 100000000;
            }

            function syncSkDownloadUrl() {
                if (!btnUnduhSk) return;
                const params = new URLSearchParams();
                if (UNIT_ID) params.set('unit_blud_id', String(UNIT_ID));
                params.set('metode', getActiveMethod());
                params.set('frekuensi', String(Math.max(1, parseInt(frekuensiInput?.value || '12', 10) || 12)));
                params.set('besaran_up', String(Math.round(parseIdMoney(besaranInput?.value))));
                if (noSkInput?.value?.trim()) params.set('no_sk', noSkInput.value.trim());
                if (tanggalSkInput?.value) params.set('tanggal_sk', tanggalSkInput.value);
                btnUnduhSk.href = `${BASE_SK_URL}?${params.toString()}`;
            }

            function syncKpiDisplay() {
                const val = parseIdMoney(besaranInput?.value);
                if (kpiBesaranEl) kpiBesaranEl.textContent = 'Rp ' + formatIdMoney(val);
                if (kpiTerbilangEl) kpiTerbilangEl.textContent = terbilangRupiahJs(val);
                syncSkDownloadUrl();
            }

            function recalculate(updateBesaranIfAuto = false) {
                let totalBelanja = 0;
                let totalUpGu = 0;
                let totalLs = 0;

                tableRows.forEach((tr) => {
                    const rowTotal = parseFloat(tr.dataset.total || '0') || 0;
                    const upGuInput = tr.querySelector('.row-upgu-input');
                    const lsDisplay = tr.querySelector('.row-ls-display');
                    let upGu = Math.min(rowTotal, Math.max(0, parseIdMoney(upGuInput?.value)));
                    const ls = Math.max(0, rowTotal - upGu);

                    if (lsDisplay) lsDisplay.textContent = 'Rp ' + formatIdMoney(ls);
                    totalBelanja += rowTotal;
                    totalUpGu += upGu;
                    totalLs += ls;
                });

                const method = getActiveMethod();
                const isRencana = method === METODE_RENCANA;
                const freq = Math.max(1, parseInt(frekuensiInput?.value || '12', 10) || 12);
                const maxUp = isRencana ? Math.floor(totalUpGu / freq) : batasPagu(totalBelanja);

                methodCards.forEach((card) => {
                    card.classList.toggle('active', card.dataset.methodCard === method);
                });
                if (frekuensiWrap) frekuensiWrap.hidden = !isRencana;
                if (hintBox) hintBox.textContent = isRencana ? HINT_RENCANA : HINT_PAGU;
                rencanaOnlyRows.forEach((el) => { el.hidden = !isRencana; });
                if (labelBatas) labelBatas.textContent = isRencana ? 'Hasil Perhitungan (maksimal)' : 'Batas Maksimal UP sesuai Pagu';

                if (sumTotalBelanjaEl) sumTotalBelanjaEl.textContent = 'Rp ' + formatIdMoney(totalBelanja);
                if (sumTotalLsEl) sumTotalLsEl.textContent = 'Rp ' + formatIdMoney(totalLs);
                if (sumTotalUpGuEl) sumTotalUpGuEl.textContent = 'Rp ' + formatIdMoney(totalUpGu);
                if (sumFrekuensiEl) sumFrekuensiEl.textContent = '÷ ' + freq + ' kali';
                if (sumBatasEl) sumBatasEl.textContent = 'Rp ' + formatIdMoney(maxUp);

                if (updateBesaranIfAuto && besaranInput) {
                    besaranInput.value = formatIdMoney(maxUp);
                }

                syncKpiDisplay();
            }

            methodRadios.forEach((radio) => {
                radio.addEventListener('change', () => {
                    besaranEditedManually = false;
                    recalculate(true);
                });
            });

            frekuensiInput?.addEventListener('input', () => {
                besaranEditedManually = false;
                recalculate(true);
            });

            tableRows.forEach((tr) => {
                const modeSel = tr.querySelector('.row-mode-select');
                const upGuInput = tr.querySelector('.row-upgu-input');
                const rowTotal = parseFloat(tr.dataset.total || '0') || 0;

                modeSel?.addEventListener('change', () => {
                    if (upGuInput) {
                        upGuInput.value = formatIdMoney(modeSel.value === 'UP/GU' ? rowTotal : 0);
                    }
                    recalculate(!besaranEditedManually && getActiveMethod() === METODE_RENCANA);
                });

                upGuInput?.addEventListener('input', function () {
                    const clamped = Math.min(rowTotal, Math.max(0, parseIdMoney(this.value)));
                    this.value = formatIdMoney(clamped);
                    if (modeSel) modeSel.value = clamped > 0 ? 'UP/GU' : 'LS';
                    recalculate(!besaranEditedManually && getActiveMethod() === METODE_RENCANA);
                });
            });

            document.getElementById('btn-set-all-upgu')?.addEventListener('click', () => {
                tableRows.forEach((tr) => {
                    const rowTotal = parseFloat(tr.dataset.total || '0') || 0;
                    const modeSel = tr.querySelector('.row-mode-select');
                    const upGuInput = tr.querySelector('.row-upgu-input');
                    if (modeSel) modeSel.value = 'UP/GU';
                    if (upGuInput) upGuInput.value = formatIdMoney(rowTotal);
                });
                recalculate(!besaranEditedManually && getActiveMethod() === METODE_RENCANA);
            });

            document.getElementById('btn-set-default-split')?.addEventListener('click', () => {
                tableRows.forEach((tr) => {
                    const kode = tr.dataset.kode || '';
                    const rowTotal = parseFloat(tr.dataset.total || '0') || 0;
                    const isLs = kode.startsWith('5.1.01.') || kode.startsWith('5.2.');
                    const modeSel = tr.querySelector('.row-mode-select');
                    const upGuInput = tr.querySelector('.row-upgu-input');
                    if (modeSel) modeSel.value = isLs ? 'LS' : 'UP/GU';
                    if (upGuInput) upGuInput.value = formatIdMoney(isLs ? 0 : rowTotal);
                });
                recalculate(!besaranEditedManually && getActiveMethod() === METODE_RENCANA);
            });

            besaranInput?.addEventListener('input', function () {
                besaranEditedManually = true;
                this.value = formatIdMoney(parseIdMoney(this.value));
                syncKpiDisplay();
            });

            noSkInput?.addEventListener('input', syncSkDownloadUrl);
            tanggalSkInput?.addEventListener('change', syncSkDownloadUrl);

            recalculate(false);
        }());
    </script>
@endsection
