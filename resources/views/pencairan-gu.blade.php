@extends('layouts.vertical', ['title' => 'Ganti Uang Persediaan (GU) BLUD', 'subTitle' => 'GU'])

@section('content')
    @php
        $tahunAktif = $tahun ?? \App\Support\TahunAnggaran::selected();
        $activeTab = request('tab', 'ppd');
        $batasNilaiUp = (int) ($nilaiUp ?? 0);
        $defaultJumlahGu = $batasNilaiUp > 0 ? number_format($batasNilaiUp, 0, ',', '.') : '0';
    @endphp

    <div class="mb-3">
        @if ($batasNilaiUp > 0)
            <small class="text-muted">Batas Nilai UP {{ $tahunAktif }} Aktif: Rp {{ number_format($batasNilaiUp, 0, ',', '.') }}</small>
        @else
            <small class="text-danger">Batas Nilai UP {{ $tahunAktif }}: belum ada UP ditetapkan</small>
        @endif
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

    {{-- Top Toolbar --}}
    <div class="card mb-3">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form method="GET" action="{{ route('pencairan-gu.index') }}" class="d-flex align-items-center gap-2">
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
                            <input type="text" class="form-control bg-light" value="{{ $selectedUnit?->nama ?: Auth::user()->upt }}" readonly style="min-width: 190px;">
                        @endif
                    </div>
                </form>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="tablist" id="guStageTabs">
                        <button type="button"
                            class="btn {{ $activeTab === 'ppd' ? 'btn-outline-primary active' : 'btn-outline-secondary' }}"
                            data-bs-toggle="tab" data-bs-target="#pane-ppd" role="tab">
                            SPPD
                        </button>
                        <button type="button"
                            class="btn {{ $activeTab === 'opd' ? 'btn-outline-primary active' : 'btn-outline-secondary' }}"
                            data-bs-toggle="tab" data-bs-target="#pane-opd" role="tab">
                            OPD
                        </button>
                        <button type="button"
                            class="btn {{ $activeTab === 'spd' ? 'btn-outline-primary active' : 'btn-outline-secondary' }}"
                            data-bs-toggle="tab" data-bs-target="#pane-spd" role="tab">
                            SPD
                        </button>
                    </div>

                    <div class="input-group input-group-sm" style="width: 185px;">
                        <span class="input-group-text bg-transparent"><i class="ri-search-line"></i></span>
                        <input type="text" id="gu-search-input" class="form-control" placeholder="Cari...">
                    </div>

                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ri-printer-line me-1"></i> Register
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('pencairan-gu.register-pdf', $selectedUnit ? ['unit_blud_id' => $selectedUnit->id] : []) }}">
                                    <i class="ri-file-pdf-2-line me-1 text-danger"></i> Unduh Register GU (PDF)
                                </a>
                            </li>
                        </ul>
                    </div>

                    @if(Auth::user()->hasRole('Bendahara Pengeluaran'))
                    <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnTambahPpdGu">
                        <i class="ri-add-circle-line me-1"></i> GU Baru
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- 3 Rekening Balance Cards --}}
    <div class="row g-3 mb-3">
        @foreach ($rekeningCards as $card)
            <div class="col-md-4">
                <div class="card h-100 mb-0">
                    <div class="card-body py-3">
                        <div class="small fw-semibold text-muted">{{ $card['title'] }}</div>
                        <div class="small text-muted mb-1">{{ $card['subtitle'] }}</div>
                        <div class="fs-5 fw-bold">Rp {{ number_format($card['saldo'], 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Stage Tables --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="tab-content" id="tabPencairanGuContent">

                {{-- ==================== TAB SPPD (PPD-GU) ==================== --}}
                <div class="tab-pane fade {{ $activeTab === 'ppd' ? 'show active' : '' }}" id="pane-ppd" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 gu-filter-table">
                            <thead class="border-bottom bg-light-subtle">
                                <tr class="small text-muted">
                                    <th class="ps-3">No SPPD</th>
                                    <th>Tanggal SPPD</th>
                                    <th style="min-width: 280px;">Uraian</th>
                                    <th>Rekening Asal</th>
                                    <th>Rekening Tujuan</th>
                                    <th class="text-end text-primary">Jumlah GU</th>
                                    <th class="text-center">Status</th>
                                    <th class="pe-3" style="width: 145px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ppdGus as $item)
                                    @php
                                        $opd = $item->opdGu;
                                        $spd = $opd?->spdGu;
                                        $statusLabel = $spd ? 'SPD' : ($opd ? 'OPD' : 'SPPD');
                                        $statusBadge = $spd ? 'bg-success-subtle text-success' : ($opd ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary');
                                        $tglSppd = $item->tanggal_sppd ?: $item->tanggal_sk;
                                        $rekAsalVal = $item->rekening_asal_id
                                            ? 'id:' . $item->rekening_asal_id
                                            : ($item->bank_asal ? 'jenis:' . $item->bank_asal : '');
                                        $rekTujuanVal = $item->rekening_tujuan_id
                                            ? 'id:' . $item->rekening_tujuan_id
                                            : ($item->bank_tujuan ? 'jenis:' . $item->bank_tujuan : '');

                                        $editPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('ppd-gu.update', $item->id),
                                            'nomor' => $item->nomor,
                                            'uraian' => $item->uraian ?: '',
                                            'rekening_asal' => $rekAsalVal,
                                            'rekening_asal_label' => trim(($item->bank_asal ?? '') . ($item->no_rek && $item->no_rek !== '-' ? ' (' . $item->no_rek . ')' : '')),
                                            'rekening_tujuan' => $rekTujuanVal,
                                            'rekening_tujuan_label' => trim(($item->bank_tujuan ?? '') . ($item->no_rek_tujuan && $item->no_rek_tujuan !== '-' ? ' (' . $item->no_rek_tujuan . ')' : '')),
                                            'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                            'tanggal_sppd' => $tglSppd ? \Carbon\Carbon::parse($tglSppd)->format('Y-m-d') : $defaultTanggalSppd,
                                            'keterangan' => $item->keterangan ?? '',
                                        ];
                                        $prosesOpdPayload = array_merge($editPayload, [
                                            'no_opd' => '',
                                            'tanggal_opd' => $defaultTanggalSppd,
                                            'nomor_dba' => '',
                                            'tanggal_dba' => '',
                                        ]);
                                    @endphp
                                    <tr class="gu-data-row">
                                        <td class="ps-3 text-nowrap"><code>{{ $item->nomor }}</code></td>
                                        <td class="text-nowrap">{{ $tglSppd ? \Carbon\Carbon::parse($tglSppd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                        <td>
                                            <div>{{ $item->uraian ?: '-' }}</div>
                                            @if (!empty($item->keterangan))
                                                <small class="text-muted">{{ $item->keterangan }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $item->bank_asal ?: '-' }}</div>
                                            @if (!empty($item->no_rek) && $item->no_rek !== '-')
                                                <small class="text-muted">{{ $item->no_rek }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $item->bank_tujuan ?: '-' }}</div>
                                            @if (!empty($item->no_rek_tujuan) && $item->no_rek_tujuan !== '-')
                                                <small class="text-muted">{{ $item->no_rek_tujuan }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap fw-semibold">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                                        </td>
                                        <td class="pe-3">
                                            <div class="d-flex gap-1 flex-nowrap">
                                                <a href="{{ route('ppd-gu.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh">
                                                    <i class="ri-file-download-line"></i>
                                                </a>
                                                @if(Auth::user()->hasRole('Bendahara Pengeluaran') && !$opd)
                                                <button type="button"
                                                    class="btn btn-sm btn-warning edit-ppd-gu-btn"
                                                    data-record='@json($editPayload)'
                                                    title="Edit">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('ppd-gu.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Yakin ingin menghapus?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                                @endif
                                                @if(Auth::user()->hasRole('Pejabat Keuangan') && !$opd)
                                                <button type="button"
                                                    class="btn btn-sm btn-info proses-opd-gu-btn"
                                                    data-record='@json($prosesOpdPayload)'
                                                    title="Proses ke OPD-GU">
                                                    <i class="ri-arrow-right-circle-line"></i> OPD
                                                </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data GU untuk periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== TAB OPD (OPD-GU) ==================== --}}
                <div class="tab-pane fade {{ $activeTab === 'opd' ? 'show active' : '' }}" id="pane-opd" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 gu-filter-table">
                            <thead class="border-bottom bg-light-subtle">
                                <tr class="small text-muted">
                                    <th class="ps-3">No OPD-GU</th>
                                    <th>Tanggal OPD</th>
                                    <th>No SPPD</th>
                                    <th style="min-width: 280px;">Uraian</th>
                                    <th>Rekening Asal</th>
                                    <th>Rekening Tujuan</th>
                                    <th class="text-end text-primary">Jumlah GU</th>
                                    <th class="text-center">Status</th>
                                    <th class="pe-3" style="width: 145px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($opdGus as $item)
                                    @php
                                        $ppd = $item->ppdGu;
                                        $spd = $item->spdGu;
                                        $tglOpd = $item->tanggal_opd ?: ($item->tanggal_dba ?: $item->created_at);
                                        $bankAsalLabel = $item->bank_asal ?: ($ppd?->bank_asal ?? '-');
                                        $noRekAsal = $ppd?->no_rek;
                                        $bankTujuanLabel = $item->bank_tujuan ?: ($ppd?->bank_tujuan ?? '-');
                                        $noRekTujuan = $item->no_rek_tujuan ?: $ppd?->no_rek_tujuan;
                                        $opdPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('opd-gu.update', $item->id),
                                            'nomor' => $ppd?->nomor ?: '-',
                                            'uraian' => $ppd?->uraian ?: '',
                                            'rekening_asal_label' => trim($bankAsalLabel . ($noRekAsal && $noRekAsal !== '-' ? ' (' . $noRekAsal . ')' : '')),
                                            'rekening_tujuan_label' => trim($bankTujuanLabel . ($noRekTujuan && $noRekTujuan !== '-' ? ' (' . $noRekTujuan . ')' : '')),
                                            'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                            'no_opd' => $item->nomor ?? '',
                                            'tanggal_opd' => $tglOpd ? \Carbon\Carbon::parse($tglOpd)->format('Y-m-d') : $defaultTanggalSppd,
                                            'nomor_dba' => $item->nomor_dba ?? '',
                                            'tanggal_dba' => $item->tanggal_dba ? \Carbon\Carbon::parse($item->tanggal_dba)->format('Y-m-d') : '',
                                        ];
                                    @endphp
                                    <tr class="gu-data-row">
                                        <td class="ps-3 text-nowrap"><code>{{ $item->nomor ?: '-' }}</code></td>
                                        <td class="text-nowrap">{{ $tglOpd ? \Carbon\Carbon::parse($tglOpd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                        <td class="text-nowrap"><code>{{ $ppd?->nomor ?: '-' }}</code></td>
                                        <td>
                                            <div>{{ $ppd?->uraian ?: '-' }}</div>
                                            @if (!empty($ppd?->keterangan))
                                                <small class="text-muted">{{ $ppd->keterangan }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $bankAsalLabel }}</div>
                                            @if (!empty($noRekAsal) && $noRekAsal !== '-')
                                                <small class="text-muted">{{ $noRekAsal }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $bankTujuanLabel }}</div>
                                            @if (!empty($noRekTujuan) && $noRekTujuan !== '-')
                                                <small class="text-muted">{{ $noRekTujuan }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap fw-semibold">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $spd ? 'bg-success-subtle text-success' : 'bg-info-subtle text-info' }}">
                                                {{ $spd ? 'SPD' : 'OPD' }}
                                            </span>
                                        </td>
                                        <td class="pe-3">
                                            <div class="d-flex gap-1 flex-nowrap">
                                                @if(Auth::user()->hasRole('Kepala Puskesmas') && !$spd)
                                                <button type="button"
                                                    class="btn btn-sm btn-info proses-spd-gu-btn"
                                                    data-record='@json($opdPayload)'
                                                    title="Proses ke SPD-GU">
                                                    <i class="ri-arrow-right-circle-line"></i> SPD
                                                </button>
                                                @endif
                                                <a href="{{ route('opd-gu.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh">
                                                    <i class="ri-file-download-line"></i>
                                                </a>
                                                @if(Auth::user()->hasRole('Pejabat Keuangan') && !$spd)
                                                <button type="button"
                                                    class="btn btn-sm btn-warning edit-opd-gu-btn"
                                                    data-record='@json($opdPayload)'
                                                    title="Edit OPD-GU">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('opd-gu.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Kembalikan pengajuan ini ke PPD-GU?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus OPD-GU"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data OPD-GU untuk periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== TAB SPD (SPD-GU) ==================== --}}
                <div class="tab-pane fade {{ $activeTab === 'spd' ? 'show active' : '' }}" id="pane-spd" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 gu-filter-table">
                            <thead class="border-bottom bg-light-subtle">
                                <tr class="small text-muted">
                                    <th class="ps-3">No SPD-GU</th>
                                    <th>Tanggal SPD</th>
                                    <th>No OPD-GU</th>
                                    <th style="min-width: 280px;">Uraian</th>
                                    <th>Rekening Asal</th>
                                    <th>Rekening Tujuan</th>
                                    <th class="text-end text-primary">Jumlah GU</th>
                                    <th class="text-center">Status</th>
                                    <th class="pe-3" style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($spdGus as $item)
                                    @php
                                        $opd = $item->opdGu;
                                        $ppd = $opd?->ppdGu;
                                        $tglSpd = $item->tanggal_spd ?: ($item->tanggal_dba ?: $item->created_at);
                                        $bankAsalLabel = $item->bank_asal ?: ($ppd?->bank_asal ?? '-');
                                        $noRekAsal = $ppd?->no_rek;
                                        $bankTujuanLabel = $item->bank_tujuan ?: ($ppd?->bank_tujuan ?? '-');
                                        $noRekTujuan = $item->no_rek_tujuan ?: $ppd?->no_rek_tujuan;
                                        $spdPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('spd-gu.update', $item->id),
                                            'uraian' => $ppd?->uraian ?: '',
                                            'rekening_asal_label' => trim($bankAsalLabel . ($noRekAsal && $noRekAsal !== '-' ? ' (' . $noRekAsal . ')' : '')),
                                            'rekening_tujuan_label' => trim($bankTujuanLabel . ($noRekTujuan && $noRekTujuan !== '-' ? ' (' . $noRekTujuan . ')' : '')),
                                            'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                            'no_opd' => $opd?->nomor ?: '-',
                                            'no_spd' => $item->nomor ?? '',
                                            'tanggal_spd' => $tglSpd ? \Carbon\Carbon::parse($tglSpd)->format('Y-m-d') : $defaultTanggalSppd,
                                        ];
                                    @endphp
                                    <tr class="gu-data-row">
                                        <td class="ps-3 text-nowrap"><code>{{ $item->nomor ?: '-' }}</code></td>
                                        <td class="text-nowrap">{{ $tglSpd ? \Carbon\Carbon::parse($tglSpd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                        <td class="text-nowrap"><code>{{ $opd?->nomor ?: '-' }}</code></td>
                                        <td>
                                            <div>{{ $ppd?->uraian ?: '-' }}</div>
                                            @if (!empty($ppd?->keterangan))
                                                <small class="text-muted">{{ $ppd->keterangan }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $bankAsalLabel }}</div>
                                            @if (!empty($noRekAsal) && $noRekAsal !== '-')
                                                <small class="text-muted">{{ $noRekAsal }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $bankTujuanLabel }}</div>
                                            @if (!empty($noRekTujuan) && $noRekTujuan !== '-')
                                                <small class="text-muted">{{ $noRekTujuan }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap fw-semibold">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-success-subtle text-success">SPD</span>
                                        </td>
                                        <td class="pe-3">
                                            <div class="d-flex gap-1 flex-nowrap">
                                                <a href="{{ route('spd-gu.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh">
                                                    <i class="ri-file-download-line"></i>
                                                </a>
                                                @if(Auth::user()->hasRole('Kepala Puskesmas'))
                                                <button type="button"
                                                    class="btn btn-sm btn-warning edit-spd-gu-btn"
                                                    data-record='@json($spdPayload)'
                                                    title="Edit SPD-GU">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('spd-gu.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Kembalikan pengajuan ini ke OPD-GU?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus SPD-GU"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data SPD-GU untuk periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ==================== MODAL TAMBAH / EDIT PPD-GU ==================== --}}
    <div class="modal fade"
        id="modalPpdGu"
        tabindex="-1"
        aria-labelledby="modalPpdGuTitle"
        aria-hidden="true"
        data-open-on-load="{{ $errors->hasAny(['nomor', 'uraian', 'rekening_asal', 'rekening_tujuan', 'jumlah', 'tanggal_sppd', 'keterangan']) ? '1' : '0' }}">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="ppd-gu-form"
                    action="{{ old('_form_action', route('ppd-gu.store')) }}"
                    method="POST"
                    data-store-url="{{ route('ppd-gu.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="ppd-gu-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_form_action" id="ppd-gu-form-action" value="{{ old('_form_action', route('ppd-gu.store')) }}">
                    <input type="hidden" name="_form_method" id="ppd-gu-form-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_editing_id" id="ppd-gu-editing-id" value="{{ old('_editing_id', '') }}">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 34px; height: 34px;">
                                <i class="ri-add-line fs-5"></i>
                            </span>
                            <div>
                                <h5 class="modal-title mb-0" id="modalPpdGuTitle">
                                    {{ old('_editing_id') ? 'Edit Ganti Uang (GU)' : 'Tambah Ganti Uang (GU)' }}
                                </h5>
                                <small class="text-muted">{{ $selectedUnit?->nama ?: Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="mb-3">
                            <label for="ppd-gu-nomor" class="form-label">No SPPD</label>
                            <input type="text"
                                id="ppd-gu-nomor"
                                name="nomor"
                                class="form-control"
                                maxlength="100"
                                placeholder="Nomor otomatis saat disimpan..."
                                value="{{ old('nomor') }}">
                        </div>

                        <div class="mb-3">
                            <label for="ppd-gu-uraian" class="form-label">Uraian</label>
                            <textarea id="ppd-gu-uraian"
                                name="uraian"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                placeholder="Masukkan uraian GU..."
                                required>{{ old('uraian') }}</textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="ppd-gu-rekening-asal" class="form-label">Rekening Asal</label>
                                <select id="ppd-gu-rekening-asal" name="rekening_asal" class="form-select" required>
                                    <option value="">Pilih rekening asal...</option>
                                    @foreach ($rekeningAsalOptions as $opt)
                                        <option value="{{ $opt['value'] }}" @selected(old('rekening_asal') === $opt['value'])>
                                            {{ $opt['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="ppd-gu-rekening-tujuan" class="form-label">Rekening Tujuan</label>
                                <select id="ppd-gu-rekening-tujuan" name="rekening_tujuan" class="form-select" required>
                                    <option value="">Pilih rekening pengeluaran...</option>
                                    @foreach ($rekeningTujuanOptions as $opt)
                                        <option value="{{ $opt['value'] }}" @selected(old('rekening_tujuan') === $opt['value'])>
                                            {{ $opt['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="ppd-gu-jumlah" class="form-label">Jumlah GU</label>
                                    <small class="text-muted">Maks. Rp {{ number_format($batasNilaiUp, 0, ',', '.') }} (nilai UP)</small>
                                </div>
                                <input type="text"
                                    id="ppd-gu-jumlah"
                                    name="jumlah"
                                    class="form-control"
                                    inputmode="numeric"
                                    placeholder="0"
                                    data-max="{{ $batasNilaiUp }}"
                                    value="{{ old('jumlah', $defaultJumlahGu) }}"
                                    required>
                                <small id="ppd-gu-jumlah-error" class="text-danger fw-semibold mt-1" style="display: none;">
                                    Jumlah GU melebihi batas nilai UP!
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label for="ppd-gu-tanggal-sppd" class="form-label">Tanggal SPPD</label>
                                <input type="date"
                                    id="ppd-gu-tanggal-sppd"
                                    name="tanggal_sppd"
                                    class="form-control"
                                    min="{{ $tahunAktif }}-01-01"
                                    max="{{ $tahunAktif }}-12-31"
                                    value="{{ old('tanggal_sppd', $defaultTanggalSppd) }}"
                                    required>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="ppd-gu-keterangan" class="form-label">Keterangan</label>
                            <textarea id="ppd-gu-keterangan"
                                name="keterangan"
                                class="form-control"
                                rows="2"
                                maxlength="1000"
                                placeholder="Keterangan tambahan (opsional)...">{{ old('keterangan') }}</textarea>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0">
                        <button type="button" class="btn btn-link text-dark text-decoration-none" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="ppd-gu-submit" class="btn btn-info text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL PROSES / EDIT OPD-GU ==================== --}}
    <div class="modal fade" id="modalOpdGu" tabindex="-1" aria-labelledby="modalOpdGuTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="opd-gu-form" action="{{ route('opd-gu.store') }}" method="POST" data-store-url="{{ route('opd-gu.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="opd-gu-method" value="POST">
                    <input type="hidden" name="ppd_gu_id" id="opd-gu-ppd-id" value="">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-info-subtle text-info" style="width: 34px; height: 34px;">
                                <i class="ri-file-check-line fs-5"></i>
                            </span>
                            <div>
                                <h5 class="modal-title mb-0" id="modalOpdGuTitle">Proses Otorisasi (OPD-GU)</h5>
                                <small class="text-muted">{{ $selectedUnit?->nama ?: Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="border rounded bg-light-subtle p-3 mb-3 small">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <span>SPPD: <code id="opd-gu-summary-sppd">-</code></span>
                                <span class="fw-bold text-primary fs-6" id="opd-gu-summary-jumlah">Rp 0</span>
                            </div>
                            <div class="text-body-secondary mb-1" id="opd-gu-summary-uraian">-</div>
                            <div class="text-muted" id="opd-gu-summary-rekening">-</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label for="opd-gu-nomor" class="form-label">No OPD-GU</label>
                                <input type="text" id="opd-gu-nomor" name="nomor" class="form-control" maxlength="100" placeholder="Nomor otomatis saat disimpan...">
                            </div>
                            <div class="col-md-5">
                                <label for="opd-gu-tanggal" class="form-label">Tanggal OPD</label>
                                <input type="date" id="opd-gu-tanggal" name="tanggal_opd" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31" value="{{ $defaultTanggalSppd }}" required>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="opd-gu-dba" class="form-label">No DBA (opsional)</label>
                                <input type="text" id="opd-gu-dba" name="nomor_dba" class="form-control" maxlength="100" placeholder="Masukkan nomor DBA bila ada...">
                            </div>
                            <div class="col-md-5">
                                <label for="opd-gu-tanggal-dba" class="form-label">Tanggal DBA (opsional)</label>
                                <input type="date" id="opd-gu-tanggal-dba" name="tanggal_dba" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0">
                        <button type="button" class="btn btn-link text-dark text-decoration-none" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL PROSES / EDIT SPD-GU ==================== --}}
    <div class="modal fade" id="modalSpdGu" tabindex="-1" aria-labelledby="modalSpdGuTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="spd-gu-form" action="{{ route('spd-gu.store') }}" method="POST" data-store-url="{{ route('spd-gu.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="spd-gu-method" value="POST">
                    <input type="hidden" name="opd_gu_id" id="spd-gu-opd-id" value="">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning" style="width: 34px; height: 34px;">
                                <i class="ri-file-download-line fs-5"></i>
                            </span>
                            <div>
                                <h5 class="modal-title mb-0" id="modalSpdGuTitle">Proses Pencairan (SPD-GU)</h5>
                                <small class="text-muted">{{ $selectedUnit?->nama ?: Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="border rounded bg-light-subtle p-3 mb-3 small">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <span>No OPD: <code id="spd-gu-summary-opd">-</code></span>
                                <span class="fw-bold text-primary fs-6" id="spd-gu-summary-jumlah">Rp 0</span>
                            </div>
                            <div class="text-body-secondary mb-1" id="spd-gu-summary-uraian">-</div>
                            <div class="text-muted" id="spd-gu-summary-rekening">-</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="spd-gu-nomor" class="form-label">No SPD-GU</label>
                                <input type="text" id="spd-gu-nomor" name="nomor" class="form-control" maxlength="100" placeholder="Nomor otomatis saat disimpan...">
                            </div>
                            <div class="col-md-5">
                                <label for="spd-gu-tanggal" class="form-label">Tanggal SPD</label>
                                <input type="date" id="spd-gu-tanggal" name="tanggal_spd" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31" value="{{ $defaultTanggalSppd }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0">
                        <button type="button" class="btn btn-link text-dark text-decoration-none" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info text-white">Simpan</button>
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

            // Stage tab pill active style sync & live search filter
            document.querySelectorAll('#guStageTabs button[data-bs-toggle="tab"]').forEach((btn) => {
                btn.addEventListener('shown.bs.tab', () => {
                    document.querySelectorAll('#guStageTabs button').forEach((b) => {
                        b.classList.toggle('btn-outline-primary', b === btn);
                        b.classList.toggle('btn-outline-secondary', b !== btn);
                    });
                });
            });

            document.getElementById('gu-search-input')?.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                document.querySelectorAll('.gu-filter-table tbody tr.gu-data-row').forEach((tr) => {
                    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });

            const modalEl = document.getElementById('modalPpdGu');
            const modalTitle = document.getElementById('modalPpdGuTitle');
            const form = document.getElementById('ppd-gu-form');
            const methodInput = document.getElementById('ppd-gu-method');
            const formActionHidden = document.getElementById('ppd-gu-form-action');
            const formMethodHidden = document.getElementById('ppd-gu-form-method');
            const editingIdInput = document.getElementById('ppd-gu-editing-id');

            const nomorInput = document.getElementById('ppd-gu-nomor');
            const uraianInput = document.getElementById('ppd-gu-uraian');
            const rekAsalSelect = document.getElementById('ppd-gu-rekening-asal');
            const rekTujuanSelect = document.getElementById('ppd-gu-rekening-tujuan');
            const jumlahInput = document.getElementById('ppd-gu-jumlah');
            const jumlahError = document.getElementById('ppd-gu-jumlah-error');
            const submitBtn = document.getElementById('ppd-gu-submit');
            const tanggalSppdInput = document.getElementById('ppd-gu-tanggal-sppd');
            const keteranganInput = document.getElementById('ppd-gu-keterangan');

            const DEFAULT_TANGGAL = @json($defaultTanggalSppd);
            const DEFAULT_JUMLAH = @json($defaultJumlahGu);

            function formatRupiahDigits(value) {
                const text = String(value ?? '').trim();
                if (text === '') return '';
                const clean = text.replace(/\./g, '').replace(/[^0-9]/g, '').replace(/^0+(?=\d)/, '');
                return clean === '' ? '0' : clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            function validateMaxUp() {
                if (!jumlahInput) return;
                const maxLimit = parseInt(jumlahInput.dataset.max || '0', 10) || 0;
                const numericVal = parseInt((jumlahInput.value || '0').replace(/\./g, ''), 10) || 0;
                const exceeds = maxLimit > 0 && numericVal > maxLimit;

                if (jumlahError) jumlahError.style.display = exceeds ? 'block' : 'none';
                if (submitBtn) submitBtn.disabled = exceeds;
                jumlahInput.classList.toggle('is-invalid', exceeds);
            }

            function ensureOption(selectEl, val, label) {
                if (!selectEl || !val) return;
                const exists = Array.from(selectEl.options).some(o => o.value === String(val));
                if (!exists) {
                    const opt = document.createElement('option');
                    opt.value = String(val);
                    opt.textContent = label || String(val);
                    selectEl.appendChild(opt);
                }
                selectEl.value = String(val);
            }

            function openModal(record = null) {
                if (record) {
                    modalTitle.textContent = 'Edit Ganti Uang (GU)';
                    form.action = record.update_url;
                    methodInput.value = 'PUT';
                    formActionHidden.value = record.update_url;
                    formMethodHidden.value = 'PUT';
                    editingIdInput.value = String(record.id || '');

                    nomorInput.value = record.nomor || '';
                    uraianInput.value = record.uraian || '';
                    ensureOption(rekAsalSelect, record.rekening_asal, record.rekening_asal_label);
                    ensureOption(rekTujuanSelect, record.rekening_tujuan, record.rekening_tujuan_label);
                    jumlahInput.value = formatRupiahDigits(record.jumlah || '0');
                    tanggalSppdInput.value = record.tanggal_sppd || DEFAULT_TANGGAL;
                    keteranganInput.value = record.keterangan || '';
                } else {
                    modalTitle.textContent = 'Tambah Ganti Uang (GU)';
                    form.action = form.dataset.storeUrl;
                    methodInput.value = 'POST';
                    formActionHidden.value = form.dataset.storeUrl;
                    formMethodHidden.value = 'POST';
                    editingIdInput.value = '';

                    nomorInput.value = '';
                    uraianInput.value = '';
                    rekAsalSelect.value = '';
                    rekTujuanSelect.value = '';
                    jumlahInput.value = DEFAULT_JUMLAH;
                    tanggalSppdInput.value = DEFAULT_TANGGAL;
                    keteranganInput.value = '';
                }

                validateMaxUp();
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            jumlahInput?.addEventListener('input', function () {
                this.value = formatRupiahDigits(this.value);
                validateMaxUp();
            });

            document.getElementById('btnTambahPpdGu')?.addEventListener('click', () => openModal(null));
            document.querySelectorAll('.edit-ppd-gu-btn').forEach((btn) => {
                btn.addEventListener('click', () => openModal(JSON.parse(btn.dataset.record)));
            });

            if (modalEl?.dataset?.openOnLoad === '1') {
                validateMaxUp();
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            // ========== OPD-GU Modal ==========
            const opdModalEl = document.getElementById('modalOpdGu');
            const opdForm = document.getElementById('opd-gu-form');
            const opdTitle = document.getElementById('modalOpdGuTitle');
            const opdMethod = document.getElementById('opd-gu-method');
            const opdPpdId = document.getElementById('opd-gu-ppd-id');
            const opdNomor = document.getElementById('opd-gu-nomor');
            const opdTanggal = document.getElementById('opd-gu-tanggal');
            const opdDba = document.getElementById('opd-gu-dba');
            const opdTanggalDba = document.getElementById('opd-gu-tanggal-dba');

            function openOpdModal(record, isEdit = false) {
                if (!opdModalEl) return;
                document.getElementById('opd-gu-summary-sppd').textContent = record.nomor || '-';
                document.getElementById('opd-gu-summary-jumlah').textContent = 'Rp ' + formatRupiahDigits(record.jumlah || '0');
                document.getElementById('opd-gu-summary-uraian').textContent = record.uraian || '-';
                document.getElementById('opd-gu-summary-rekening').textContent =
                    (record.rekening_asal_label || '-') + ' → ' + (record.rekening_tujuan_label || '-');

                if (isEdit) {
                    opdTitle.textContent = 'Edit Otorisasi (OPD-GU)';
                    opdForm.action = record.update_url;
                    opdMethod.value = 'PUT';
                    opdPpdId.value = String(record.id || '');
                    opdNomor.value = record.no_opd || '';
                    opdTanggal.value = record.tanggal_opd || DEFAULT_TANGGAL;
                    opdDba.value = record.nomor_dba || '';
                    opdTanggalDba.value = record.tanggal_dba || '';
                } else {
                    opdTitle.textContent = 'Proses Otorisasi (OPD-GU)';
                    opdForm.action = opdForm.dataset.storeUrl;
                    opdMethod.value = 'POST';
                    opdPpdId.value = String(record.id || '');
                    opdNomor.value = '';
                    opdTanggal.value = DEFAULT_TANGGAL;
                    opdDba.value = '';
                    opdTanggalDba.value = '';
                }

                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(opdModalEl).show();
            }

            document.querySelectorAll('.proses-opd-gu-btn').forEach((btn) => {
                btn.addEventListener('click', () => openOpdModal(JSON.parse(btn.dataset.record), false));
            });
            document.querySelectorAll('.edit-opd-gu-btn').forEach((btn) => {
                btn.addEventListener('click', () => openOpdModal(JSON.parse(btn.dataset.record), true));
            });

            // ========== SPD-GU Modal ==========
            const spdModalEl = document.getElementById('modalSpdGu');
            const spdForm = document.getElementById('spd-gu-form');
            const spdTitle = document.getElementById('modalSpdGuTitle');
            const spdMethod = document.getElementById('spd-gu-method');
            const spdOpdId = document.getElementById('spd-gu-opd-id');
            const spdNomor = document.getElementById('spd-gu-nomor');
            const spdTanggal = document.getElementById('spd-gu-tanggal');

            function openSpdModal(record, isEdit = false) {
                if (!spdModalEl) return;
                document.getElementById('spd-gu-summary-opd').textContent = record.no_opd || '-';
                document.getElementById('spd-gu-summary-jumlah').textContent = 'Rp ' + formatRupiahDigits(record.jumlah || '0');
                document.getElementById('spd-gu-summary-uraian').textContent = record.uraian || '-';
                document.getElementById('spd-gu-summary-rekening').textContent =
                    (record.rekening_asal_label || '-') + ' → ' + (record.rekening_tujuan_label || '-');

                if (isEdit) {
                    spdTitle.textContent = 'Edit Pencairan (SPD-GU)';
                    spdForm.action = record.update_url;
                    spdMethod.value = 'PUT';
                    spdOpdId.value = String(record.id || '');
                    spdNomor.value = record.no_spd || '';
                    spdTanggal.value = record.tanggal_spd || DEFAULT_TANGGAL;
                } else {
                    spdTitle.textContent = 'Proses Pencairan (SPD-GU)';
                    spdForm.action = spdForm.dataset.storeUrl;
                    spdMethod.value = 'POST';
                    spdOpdId.value = String(record.id || '');
                    spdNomor.value = '';
                    spdTanggal.value = DEFAULT_TANGGAL;
                }

                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(spdModalEl).show();
            }

            document.querySelectorAll('.proses-spd-gu-btn').forEach((btn) => {
                btn.addEventListener('click', () => openSpdModal(JSON.parse(btn.dataset.record), false));
            });
            document.querySelectorAll('.edit-spd-gu-btn').forEach((btn) => {
                btn.addEventListener('click', () => openSpdModal(JSON.parse(btn.dataset.record), true));
            });
        }());
    </script>
@endsection
