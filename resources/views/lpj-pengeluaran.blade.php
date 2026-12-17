@extends('layouts.vertical', ['title' => 'LPJ Pengeluaran UP/GU', 'subTitle' => 'Penatausahaan'])

@section('content')
    @php
        $tahunAktif = $tahun ?? \App\Support\TahunAnggaran::selected();
        $namaBulanIni = $bulanList[$selectedBulan] ?? 'Desember';
        $realisasiFormatted = rtrim(rtrim(number_format($realisasiPersen, 1, ',', '.'), '0'), ',');
        if ($realisasiFormatted === '') {
            $realisasiFormatted = '0';
        }

        $availableKwitansiJs = $kwitansiTersedia->map(function ($row) {
            return [
                'id' => (int) $row->id,
                'no_transaksi' => $row->no_transaksi ?: '-',
                'tanggal' => $row->tanggal ? \Carbon\Carbon::parse($row->tanggal)->format('d/m/Y') : '-',
                'kode_rekening' => $row->kode_rekening ?: '-',
                'uraian' => $row->uraian ?: '-',
                'jumlah' => (int) $row->pengeluaran,
            ];
        })->values()->all();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-0 fw-bold">LPJ Pengeluaran BLUD</h5>
            <small class="text-muted">Tahun Anggaran {{ $tahunAktif }}</small>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Top Unit Kerja & Action Card --}}
    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <form method="GET" action="{{ route('lpj-pengeluaran.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text">Unit Kerja</span>
                        @if ($canFilterUnit)
                            <select name="unit_blud_id" class="form-select" onchange="this.form.submit()">
                                @foreach ($unitOptions as $u)
                                    <option value="{{ $u->id }}" @selected((int) $selectedUnit?->id === (int) $u->id)>
                                        {{ $u->nama }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" class="form-control bg-light" value="{{ $selectedUnit?->nama ?: Auth::user()->upt }}" readonly style="min-width: 210px;">
                        @endif
                    </div>

                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text">Bulan</span>
                        <select name="bulan" class="form-select" onchange="this.form.submit()">
                            @foreach ($bulanList as $num => $nama)
                                <option value="{{ $num }}" @selected((int) $selectedBulan === (int) $num)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>

                @if(Auth::user()->hasRole('Bendahara Pengeluaran'))
                    <button type="button" class="btn btn-success btn-sm fw-semibold px-3" id="btnTambahLpjUpGu">
                        <i class="ri-add-circle-line me-1"></i> Tambah LPJ UP/GU
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Ringkasan Bulanan --}}
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">LPJ s.d. Bulan Lalu</h6>
                    <div class="d-flex justify-content-between py-1 small text-muted">
                        <span>Gaji</span>
                        <span>Rp {{ number_format($sdBulanLalu['gaji'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small text-muted">
                        <span>Barang/Jasa (LS)</span>
                        <span>Rp {{ number_format($sdBulanLalu['barang'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small text-muted">
                        <span>UP/GU</span>
                        <span>Rp {{ number_format($sdBulanLalu['up_gu'], 0, ',', '.') }}</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold small">
                        <span>Total</span>
                        <span>Rp {{ number_format($sdBulanLalu['total'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">LPJ Bulan Ini ({{ $namaBulanIni }})</h6>
                    <div class="d-flex justify-content-between py-1 small text-muted">
                        <span>Gaji</span>
                        <span>Rp {{ number_format($bulanIni['gaji'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small text-muted">
                        <span>Barang/Jasa (LS)</span>
                        <span>Rp {{ number_format($bulanIni['barang'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 small text-muted">
                        <span>UP/GU</span>
                        <span>Rp {{ number_format($bulanIni['up_gu'], 0, ',', '.') }}</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold small">
                        <span>Total</span>
                        <span>Rp {{ number_format($bulanIni['total'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 mb-0 bg-primary-subtle border border-primary-subtle">
                <div class="card-body py-3">
                    <div class="small text-primary mb-1">Total UP Disahkan</div>
                    <div class="fs-5 fw-bold text-primary">Rp {{ number_format($totalUpDisahkan, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 mb-0 bg-warning-subtle border border-warning-subtle">
                <div class="card-body py-3">
                    <div class="small text-warning-emphasis mb-1">Total Sudah LPJ (UP/GU)</div>
                    <div class="fs-5 fw-bold text-warning-emphasis">Rp {{ number_format($totalSudahLpj, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 mb-0 bg-danger-subtle border border-danger-subtle">
                <div class="card-body py-3">
                    <div class="small text-danger mb-1">Realisasi UP</div>
                    <div class="fs-5 fw-bold text-danger">{{ $realisasiFormatted }}%</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 mb-0 {{ $memenuhiSyaratGu ? 'bg-success-subtle border-success-subtle' : 'border' }}">
                <div class="card-body py-3">
                    <div class="small {{ $memenuhiSyaratGu ? 'text-success' : 'text-muted' }} mb-1">Syarat GU (min. 50%)</div>
                    <div class="fs-5 fw-bold {{ $memenuhiSyaratGu ? 'text-success' : 'text-body' }}">
                        {{ $memenuhiSyaratGu ? 'Memenuhi' : 'Belum Memenuhi' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar LPJ UP/GU --}}
    <div class="card">
        <div class="card-body">
            @if ($lpjList->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="ri-file-text-line d-block mb-2" style="font-size: 2.5rem; opacity: 0.45;"></i>
                    <p class="mb-0">Belum ada LPJ untuk tahun ini.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>No LPJ</th>
                                <th>Bulan</th>
                                <th>Tanggal Dibuat</th>
                                <th style="min-width: 240px;">Uraian</th>
                                <th class="text-center">Kwitansi</th>
                                <th class="text-end">Total Nominal</th>
                                <th class="text-center">Status</th>
                                <th style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lpjList as $lpj)
                                @php
                                    $lpjItemsPayload = $lpj->items->map(function ($it) {
                                        return [
                                            'id' => (int) $it->bku_bendahara_pengeluaran_id,
                                            'no_transaksi' => $it->no_transaksi ?: '-',
                                            'tanggal' => $it->tanggal ? \Carbon\Carbon::parse($it->tanggal)->format('d/m/Y') : '-',
                                            'kode_rekening' => $it->kode_rekening ?: '-',
                                            'uraian' => $it->uraian ?: '-',
                                            'jumlah' => (int) $it->jumlah,
                                        ];
                                    })->values()->all();

                                    $editPayload = [
                                        'id' => $lpj->id,
                                        'update_url' => route('lpj-pengeluaran.update', $lpj->id),
                                        'bulan' => (int) $lpj->bulan,
                                        'tanggal_dibuat' => $lpj->tanggal_dibuat ? $lpj->tanggal_dibuat->format('Y-m-d') : $defaultTanggalDibuat,
                                        'uraian' => $lpj->uraian ?? '',
                                        'items' => $lpjItemsPayload,
                                    ];
                                @endphp
                                <tr>
                                    <td class="text-nowrap"><code>{{ $lpj->nomor }}</code></td>
                                    <td class="text-nowrap">{{ $bulanList[(int) $lpj->bulan] ?? '-' }}</td>
                                    <td class="text-nowrap">{{ $lpj->tanggal_dibuat ? $lpj->tanggal_dibuat->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                    <td>{{ $lpj->uraian ?: '-' }}</td>
                                    <td class="text-center text-nowrap">{{ $lpj->items->count() }} item</td>
                                    <td class="text-end text-nowrap fw-semibold">Rp {{ number_format($lpj->total_jumlah, 0, ',', '.') }}</td>
                                    <td class="text-center text-nowrap">
                                        @if ($lpj->status === 'disahkan')
                                            <span class="badge bg-success-subtle text-success">Disahkan</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">Draft</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1 flex-nowrap">
                                            <a href="{{ route('lpj-pengeluaran.pdf', $lpj->id) }}" class="btn btn-sm btn-success" title="Unduh PDF">
                                                <i class="ri-file-download-line"></i>
                                            </a>

                                            @if(Auth::user()->hasAnyRole(['Kepala Puskesmas', 'Pejabat Keuangan']))
                                                @if ($lpj->status !== 'disahkan')
                                                    <form action="{{ route('lpj-pengeluaran.sahkan', $lpj->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-info" title="Sahkan LPJ">
                                                            <i class="ri-check-double-line"></i> Sahkan
                                                        </button>
                                                    </form>
                                                @else
                                                    <form action="{{ route('lpj-pengeluaran.batal-sahkan', $lpj->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Batalkan Pengesahan">
                                                            <i class="ri-close-circle-line"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif

                                            @if(Auth::user()->hasRole('Bendahara Pengeluaran') && $lpj->status !== 'disahkan')
                                                <button type="button"
                                                    class="btn btn-sm btn-warning edit-lpj-btn"
                                                    data-record='@json($editPayload)'
                                                    title="Edit">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('lpj-pengeluaran.destroy', $lpj->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Yakin ingin menghapus LPJ ini?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- ==================== MODAL TAMBAH / EDIT LPJ UP/GU ==================== --}}
    <div class="modal fade" id="modalLpjUpGu" tabindex="-1" aria-labelledby="modalLpjUpGuTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="lpj-up-gu-form" action="{{ route('lpj-pengeluaran.store') }}" method="POST" data-store-url="{{ route('lpj-pengeluaran.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="lpj-form-method" value="POST">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div>
                            <h5 class="modal-title mb-0" id="modalLpjUpGuTitle">Tambah LPJ UP/GU</h5>
                            <small class="text-muted">{{ $selectedUnit?->nama ?: Auth::user()->upt }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="lpj-bulan" class="form-label">Bulan LPJ</label>
                                <select id="lpj-bulan" name="bulan" class="form-select" required>
                                    @foreach ($bulanList as $num => $nama)
                                        <option value="{{ $num }}" @selected((int) $selectedBulan === (int) $num)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="lpj-tanggal-dibuat" class="form-label">Tanggal Dibuat</label>
                                <input type="date"
                                    id="lpj-tanggal-dibuat"
                                    name="tanggal_dibuat"
                                    class="form-control"
                                    min="{{ $tahunAktif }}-01-01"
                                    max="{{ $tahunAktif }}-12-31"
                                    value="{{ $defaultTanggalDibuat }}"
                                    required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="lpj-uraian" class="form-label">Uraian (opsional)</label>
                            <textarea id="lpj-uraian"
                                name="uraian"
                                class="form-control"
                                rows="2"
                                maxlength="1000"
                                placeholder="Keterangan LPJ..."></textarea>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                            <label class="form-label mb-0">Pilih Kwitansi (sudah BKU, belum LPJ)</label>
                            <small class="text-muted" id="lpj-selected-summary" style="display: none;">
                                Dipilih: <strong id="lpj-selected-count">0</strong> kwitansi |
                                Total: <strong class="text-primary" id="lpj-selected-total">Rp 0</strong>
                            </small>
                        </div>

                        <div id="lpj-kwitansi-empty" class="text-center py-5 text-muted border rounded" style="display: none;">
                            <i class="ri-checkbox-circle-line d-block mb-2" style="font-size: 2.2rem; opacity: 0.45;"></i>
                            <p class="mb-0">Tidak ada kwitansi yang bisa di-LPJ-kan untuk kategori ini.</p>
                        </div>

                        <div id="lpj-kwitansi-table-wrap" class="table-responsive border rounded" style="max-height: 260px; overflow-y: auto; display: none;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 38px;" class="text-center">
                                            <input type="checkbox" class="form-check-input" id="lpj-check-all" title="Pilih semua">
                                        </th>
                                        <th>No Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Kode Rekening</th>
                                        <th>Uraian</th>
                                        <th class="text-end">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody id="lpj-kwitansi-tbody"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0">
                        <button type="button" class="btn btn-link text-dark text-decoration-none" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="lpj-submit-btn" class="btn btn-success">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        (function () {
            'use strict';

            const AVAILABLE_KWITANSI = @json($availableKwitansiJs);
            const DEFAULT_BULAN = @json((int) $selectedBulan);
            const DEFAULT_TANGGAL = @json($defaultTanggalDibuat);

            const modalEl = document.getElementById('modalLpjUpGu');
            const modalTitle = document.getElementById('modalLpjUpGuTitle');
            const form = document.getElementById('lpj-up-gu-form');
            const methodInput = document.getElementById('lpj-form-method');
            const bulanSelect = document.getElementById('lpj-bulan');
            const tanggalInput = document.getElementById('lpj-tanggal-dibuat');
            const uraianInput = document.getElementById('lpj-uraian');

            const emptyBox = document.getElementById('lpj-kwitansi-empty');
            const tableWrap = document.getElementById('lpj-kwitansi-table-wrap');
            const tbody = document.getElementById('lpj-kwitansi-tbody');
            const checkAllBox = document.getElementById('lpj-check-all');
            const summaryBar = document.getElementById('lpj-selected-summary');
            const countSpan = document.getElementById('lpj-selected-count');
            const totalSpan = document.getElementById('lpj-selected-total');
            const submitBtn = document.getElementById('lpj-submit-btn');

            function formatRp(num) {
                return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
            }

            function updateSelectionSummary() {
                const boxes = Array.from(tbody.querySelectorAll('.lpj-item-check'));
                const checked = boxes.filter(b => b.checked);
                const sum = checked.reduce((acc, b) => acc + (parseInt(b.dataset.jumlah || '0', 10) || 0), 0);

                countSpan.textContent = String(checked.length);
                totalSpan.textContent = formatRp(sum);
                if (checkAllBox) {
                    checkAllBox.checked = boxes.length > 0 && checked.length === boxes.length;
                }
                if (submitBtn) {
                    submitBtn.disabled = checked.length === 0;
                    submitBtn.style.display = boxes.length === 0 ? 'none' : '';
                }
            }

            function renderKwitansiList(items, precheckedIds = new Set()) {
                tbody.innerHTML = '';

                if (!items.length) {
                    emptyBox.style.display = '';
                    tableWrap.style.display = 'none';
                    summaryBar.style.display = 'none';
                    updateSelectionSummary();
                    return;
                }

                emptyBox.style.display = 'none';
                tableWrap.style.display = '';
                summaryBar.style.display = '';

                items.forEach((item) => {
                    const tr = document.createElement('tr');
                    const checked = precheckedIds.has(Number(item.id));
                    tr.innerHTML = `
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input lpj-item-check"
                                name="bku_ids[]" value="${item.id}" data-jumlah="${item.jumlah}"
                                ${checked ? 'checked' : ''}>
                        </td>
                        <td class="text-nowrap"><code></code></td>
                        <td class="text-nowrap"></td>
                        <td class="text-nowrap"></td>
                        <td></td>
                        <td class="text-end text-nowrap fw-semibold"></td>
                    `;
                    tr.children[1].querySelector('code').textContent = item.no_transaksi;
                    tr.children[2].textContent = item.tanggal;
                    tr.children[3].textContent = item.kode_rekening;
                    tr.children[4].textContent = item.uraian;
                    tr.children[5].textContent = formatRp(item.jumlah);
                    tbody.appendChild(tr);
                });

                tbody.querySelectorAll('.lpj-item-check').forEach((cb) => {
                    cb.addEventListener('change', updateSelectionSummary);
                });

                updateSelectionSummary();
            }

            function openLpjModal(record = null) {
                if (record) {
                    modalTitle.textContent = 'Edit LPJ UP/GU';
                    form.action = record.update_url;
                    methodInput.value = 'PUT';
                    bulanSelect.value = String(record.bulan || DEFAULT_BULAN);
                    tanggalInput.value = record.tanggal_dibuat || DEFAULT_TANGGAL;
                    uraianInput.value = record.uraian || '';

                    const ownItems = record.items || [];
                    const prechecked = new Set(ownItems.map(i => Number(i.id)));
                    const merged = [...ownItems, ...AVAILABLE_KWITANSI.filter(a => !prechecked.has(Number(a.id)))];
                    renderKwitansiList(merged, prechecked);
                } else {
                    modalTitle.textContent = 'Tambah LPJ UP/GU';
                    form.action = form.dataset.storeUrl;
                    methodInput.value = 'POST';
                    bulanSelect.value = String(DEFAULT_BULAN);
                    tanggalInput.value = DEFAULT_TANGGAL;
                    uraianInput.value = '';
                    renderKwitansiList(AVAILABLE_KWITANSI, new Set());
                }

                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            checkAllBox?.addEventListener('change', function () {
                const checked = this.checked;
                tbody.querySelectorAll('.lpj-item-check').forEach((cb) => {
                    cb.checked = checked;
                });
                updateSelectionSummary();
            });

            document.getElementById('btnTambahLpjUpGu')?.addEventListener('click', () => openLpjModal(null));
            document.querySelectorAll('.edit-lpj-btn').forEach((btn) => {
                btn.addEventListener('click', () => openLpjModal(JSON.parse(btn.dataset.record)));
            });
        }());
    </script>
@endsection
