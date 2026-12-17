@extends('layouts.vertical', ['title' => 'Pembayaran Langsung (LS) BLUD', 'subTitle' => 'LS'])

@section('content')
    @php
        $tahunAktif = $tahun ?? \App\Support\TahunAnggaran::selected();
        $activeTab = request('tab', 'ppd');

        $rekanansJs = $rekanans->map(fn ($r) => [
            'id' => (int) $r->id,
            'nama' => $r->nama,
            'npwp' => $r->npwp ?? '',
            'nama_bank' => $r->nama_bank ?? '',
            'nomor_rekening' => $r->nomor_rekening ?? '',
            'alamat' => $r->alamat ?? '',
            'telepon' => $r->telepon ?? '',
            'update_url' => route('rekanan.update', $r->id),
        ])->values()->all();
    @endphp

    <div class="mb-3">
        @if ($rbaCount > 0)
            <small class="text-muted">RBA {{ $tahunAktif }} Aktif: {{ $rbaCount }} item rincian belanja (Total Pagu Rp {{ number_format($totalRbaPagu, 0, ',', '.') }})</small>
        @else
            <small class="text-danger">DBA/RBA Aktif: belum ada RBA {{ $tahunAktif }} yang disahkan</small>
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
                <form method="GET" action="{{ route('pencairan-ls.index') }}" class="d-flex align-items-center gap-2">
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
                    <div class="btn-group btn-group-sm" role="tablist" id="lsStageTabs">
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
                        <input type="text" id="ls-search-input" class="form-control" placeholder="Cari...">
                    </div>

                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ri-printer-line me-1"></i> Register
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('pencairan-ls.register-pdf', $selectedUnit ? ['unit_blud_id' => $selectedUnit->id] : []) }}">
                                    <i class="ri-file-pdf-2-line me-1 text-danger"></i> Unduh Register LS (PDF)
                                </a>
                            </li>
                        </ul>
                    </div>

                    @if(Auth::user()->hasAnyRole(['PPTK', 'Pejabat Keuangan']))
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnKelolaRekanan" data-bs-toggle="modal" data-bs-target="#modalKelolaRekanan">
                        <i class="ri-building-2-line me-1"></i> Kelola Rekanan
                    </button>
                    @endif

                    @if(Auth::user()->hasRole('PPTK'))
                    <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnLsBaru">
                        <i class="ri-add-circle-line me-1"></i> LS Baru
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
            <div class="tab-content" id="tabPencairanLSContent">

                {{-- ==================== TAB SPPD (PPD-LS) ==================== --}}
                <div class="tab-pane fade {{ $activeTab === 'ppd' ? 'show active' : '' }}" id="pane-ppd" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 ls-filter-table">
                            <thead class="border-bottom bg-light-subtle">
                                <tr class="small text-muted">
                                    <th class="ps-3">No SPPD</th>
                                    <th>Tanggal</th>
                                    <th style="min-width: 240px;">Rekanan</th>
                                    <th style="min-width: 260px;">Kode Rekening</th>
                                    <th class="text-end text-primary">Jumlah</th>
                                    <th class="text-center">Status</th>
                                    <th class="pe-3" style="width: 145px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ppdLss as $item)
                                    @php
                                        $opd = $item->opdLs;
                                        $spd = $opd?->spdLs;
                                        $statusLabel = $spd ? 'SPD' : ($opd ? 'OPD' : 'SPPD');
                                        $statusBadge = $spd ? 'bg-success-subtle text-success' : ($opd ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary');
                                        $tglBayar = $item->tanggal_bayar ?: $item->tanggal_sk;
                                        $rekAsalVal = $item->rekening_asal_id
                                            ? 'id:' . $item->rekening_asal_id
                                            : ($item->bank_asal ? 'jenis:' . $item->bank_asal : '');
                                        $rekananNama = $item->rekanan?->nama ?: ($item->kepada ?: '-');
                                        $taxKeys = collect($item->rincian_pajak ?? [])->pluck('kode')->filter()->values()->all();

                                        $editPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('ppd-ls.update', $item->id),
                                            'rekanan_id' => $item->rekanan_id ? (int) $item->rekanan_id : '',
                                            'rekanan_nama' => $rekananNama,
                                            'mode_rekening' => $item->mode_rekening ?: 'kode_rekening',
                                            'kode_rekening' => $item->kode_rekening ?: '',
                                            'rencana_kebutuhan_id' => $item->rencana_kebutuhan_id ? (int) $item->rencana_kebutuhan_id : '',
                                            'tanggal_bayar' => $tglBayar ? \Carbon\Carbon::parse($tglBayar)->format('Y-m-d') : $defaultTanggal,
                                            'rekening_asal' => $rekAsalVal,
                                            'rekening_asal_label' => trim(($item->bank_asal ?? '') . ($item->no_rek && $item->no_rek !== '-' ? ' (' . $item->no_rek . ')' : '')),
                                            'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                            'nomor' => $item->nomor,
                                            'uraian' => $item->uraian ?: '',
                                            'keterangan' => $item->keterangan ?? '',
                                            'pajak_keys' => $taxKeys,
                                        ];
                                        $prosesOpdPayload = [
                                            'id' => $item->id,
                                            'nomor' => $item->nomor,
                                            'rekanan_nama' => $rekananNama,
                                            'kode_rekening' => $item->kode_rekening ?: '-',
                                            'uraian' => $item->uraian ?: '-',
                                            'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                            'potongan' => (string) ((int) round((float) ($item->potongan ?? 0))),
                                            'jumlah_akhir' => (string) ((int) round((float) ($item->jumlah_akhir ?? $item->jumlah))),
                                        ];
                                    @endphp
                                    <tr class="ls-data-row">
                                        <td class="ps-3 text-nowrap"><code>{{ $item->nomor }}</code></td>
                                        <td class="text-nowrap">{{ $tglBayar ? \Carbon\Carbon::parse($tglBayar)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $rekananNama }}</div>
                                            @if (!empty($item->bank_tujuan) && $item->bank_tujuan !== '-')
                                                <small class="text-muted">{{ $item->bank_tujuan }}{{ $item->no_rek_tujuan && $item->no_rek_tujuan !== '-' ? ' (' . $item->no_rek_tujuan . ')' : '' }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @if (!empty($item->kode_rekening))
                                                <div><code>{{ $item->kode_rekening }}</code></div>
                                            @endif
                                            <div>{{ $item->uraian ?: '-' }}</div>
                                            @if (!empty($item->keterangan))
                                                <small class="text-muted">{{ $item->keterangan }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="fw-semibold">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</div>
                                            @if (($item->potongan ?? 0) > 0)
                                                <small class="text-muted">Pot: Rp {{ number_format($item->potongan, 0, ',', '.') }} | Netto: Rp {{ number_format($item->jumlah_akhir, 0, ',', '.') }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                                        </td>
                                        <td class="pe-3">
                                            <div class="d-flex gap-1 flex-nowrap">
                                                <a href="{{ route('ppd-ls.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh SPPD-LS">
                                                    <i class="ri-file-download-line"></i>
                                                </a>
                                                @if(Auth::user()->hasRole('PPTK') && !$opd)
                                                <button type="button" class="btn btn-sm btn-warning edit-ppd-ls-btn" data-record='@json($editPayload)' title="Edit">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('ppd-ls.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Yakin ingin menghapus pengajuan LS ini?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                                @endif
                                                @if(Auth::user()->hasRole('Pejabat Keuangan') && !$opd)
                                                <button type="button" class="btn btn-sm btn-info proses-opd-ls-btn" data-record='@json($prosesOpdPayload)' title="Proses ke OPD-LS">
                                                    <i class="ri-arrow-right-circle-line"></i> OPD
                                                </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data LS untuk periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== TAB OPD (OPD-LS) ==================== --}}
                <div class="tab-pane fade {{ $activeTab === 'opd' ? 'show active' : '' }}" id="pane-opd" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 ls-filter-table">
                            <thead class="border-bottom bg-light-subtle">
                                <tr class="small text-muted">
                                    <th class="ps-3">No OPD-LS</th>
                                    <th>Tanggal OPD</th>
                                    <th>No SPPD</th>
                                    <th style="min-width: 240px;">Rekanan</th>
                                    <th style="min-width: 260px;">Kode Rekening</th>
                                    <th class="text-end text-primary">Jumlah</th>
                                    <th class="text-center">Status</th>
                                    <th class="pe-3" style="width: 145px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($opdLss as $item)
                                    @php
                                        $ppd = $item->ppdLs;
                                        $spd = $item->spdLs;
                                        $tglOpd = $item->tanggal_opd ?: ($item->tanggal_dba ?: $item->created_at);
                                        $rekananNama = $ppd?->rekanan?->nama ?: ($item->kepada ?: '-');
                                        $opdPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('opd-ls.update', $item->id),
                                            'nomor' => $ppd?->nomor ?: '-',
                                            'no_opd' => $item->nomor ?: '',
                                            'tanggal_opd' => $tglOpd ? \Carbon\Carbon::parse($tglOpd)->format('Y-m-d') : $defaultTanggal,
                                            'nomor_dba' => $item->nomor_dba ?? '',
                                            'tanggal_dba' => $item->tanggal_dba ? \Carbon\Carbon::parse($item->tanggal_dba)->format('Y-m-d') : '',
                                            'rekanan_nama' => $rekananNama,
                                            'kode_rekening' => $ppd?->kode_rekening ?: '-',
                                            'uraian' => $ppd?->uraian ?: '-',
                                            'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                        ];
                                    @endphp
                                    <tr class="ls-data-row">
                                        <td class="ps-3 text-nowrap"><code>{{ $item->nomor ?: '-' }}</code></td>
                                        <td class="text-nowrap">{{ $tglOpd ? \Carbon\Carbon::parse($tglOpd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                        <td class="text-nowrap"><code>{{ $ppd?->nomor ?: '-' }}</code></td>
                                        <td>{{ $rekananNama }}</td>
                                        <td>
                                            @if (!empty($ppd?->kode_rekening))
                                                <div><code>{{ $ppd->kode_rekening }}</code></div>
                                            @endif
                                            <div>{{ $ppd?->uraian ?: '-' }}</div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="fw-semibold">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</div>
                                            @if (($item->potongan ?? 0) > 0)
                                                <small class="text-muted">Pot: Rp {{ number_format($item->potongan, 0, ',', '.') }} | Netto: Rp {{ number_format($item->jumlah_akhir, 0, ',', '.') }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $spd ? 'bg-success-subtle text-success' : 'bg-info-subtle text-info' }}">
                                                {{ $spd ? 'SPD' : 'OPD' }}
                                            </span>
                                        </td>
                                        <td class="pe-3">
                                            <div class="d-flex gap-1 flex-nowrap">
                                                @if(Auth::user()->hasRole('Kepala Puskesmas') && !$spd)
                                                <button type="button" class="btn btn-sm btn-info proses-spd-ls-btn" data-record='@json($opdPayload)' title="Proses ke SPD-LS">
                                                    <i class="ri-arrow-right-circle-line"></i> SPD
                                                </button>
                                                @endif
                                                <a href="{{ route('opd-ls.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh OPD-LS">
                                                    <i class="ri-file-download-line"></i>
                                                </a>
                                                @if(Auth::user()->hasRole('Pejabat Keuangan') && !$spd)
                                                <button type="button" class="btn btn-sm btn-warning edit-opd-ls-btn" data-record='@json($opdPayload)' title="Edit OPD-LS">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('opd-ls.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Kembalikan pengajuan ini ke SPPD?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus OPD-LS"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data OPD-LS untuk periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== TAB SPD (SPD-LS) ==================== --}}
                <div class="tab-pane fade {{ $activeTab === 'spd' ? 'show active' : '' }}" id="pane-spd" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 ls-filter-table">
                            <thead class="border-bottom bg-light-subtle">
                                <tr class="small text-muted">
                                    <th class="ps-3">No SPD-LS</th>
                                    <th>Tanggal SPD</th>
                                    <th>No OPD-LS</th>
                                    <th style="min-width: 240px;">Rekanan</th>
                                    <th style="min-width: 260px;">Kode Rekening</th>
                                    <th class="text-end text-primary">Jumlah</th>
                                    <th class="text-center">Status</th>
                                    <th class="pe-3" style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($spdLss as $item)
                                    @php
                                        $opd = $item->opdLs;
                                        $ppd = $opd?->ppdLs;
                                        $tglSpd = $item->tanggal_spd ?: ($item->tanggal_dba ?: $item->created_at);
                                        $rekananNama = $ppd?->rekanan?->nama ?: ($item->kepada ?: '-');
                                        $spdPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('spd-ls.update', $item->id),
                                            'no_opd' => $opd?->nomor ?: '-',
                                            'no_spd' => $item->nomor ?: '',
                                            'tanggal_spd' => $tglSpd ? \Carbon\Carbon::parse($tglSpd)->format('Y-m-d') : $defaultTanggal,
                                            'rekanan_nama' => $rekananNama,
                                            'kode_rekening' => $ppd?->kode_rekening ?: '-',
                                            'uraian' => $ppd?->uraian ?: '-',
                                            'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                        ];
                                    @endphp
                                    <tr class="ls-data-row">
                                        <td class="ps-3 text-nowrap"><code>{{ $item->nomor ?: '-' }}</code></td>
                                        <td class="text-nowrap">{{ $tglSpd ? \Carbon\Carbon::parse($tglSpd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                        <td class="text-nowrap"><code>{{ $opd?->nomor ?: '-' }}</code></td>
                                        <td>{{ $rekananNama }}</td>
                                        <td>
                                            @if (!empty($ppd?->kode_rekening))
                                                <div><code>{{ $ppd->kode_rekening }}</code></div>
                                            @endif
                                            <div>{{ $ppd?->uraian ?: '-' }}</div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="fw-semibold">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</div>
                                            @if (($item->potongan ?? 0) > 0)
                                                <small class="text-muted">Pot: Rp {{ number_format($item->potongan, 0, ',', '.') }} | Netto: Rp {{ number_format($item->jumlah_akhir, 0, ',', '.') }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success-subtle text-success">SPD</span>
                                        </td>
                                        <td class="pe-3">
                                            <div class="d-flex gap-1 flex-nowrap">
                                                <a href="{{ route('spd-ls.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh SPD-LS">
                                                    <i class="ri-file-download-line"></i>
                                                </a>
                                                @if(Auth::user()->hasRole('Kepala Puskesmas'))
                                                <button type="button" class="btn btn-sm btn-warning edit-spd-ls-btn" data-record='@json($spdPayload)' title="Edit SPD-LS">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('spd-ls.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Kembalikan pengajuan ini ke OPD?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus SPD-LS"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data SPD-LS untuk periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ==================== MODAL TAMBAH / EDIT LS ==================== --}}
    <div class="modal fade"
        id="modalPpdLs"
        tabindex="-1"
        aria-labelledby="modalPpdLsTitle"
        aria-hidden="true"
        data-open-on-load="{{ $errors->hasAny(['rekanan_id', 'kode_rekening', 'tanggal_bayar', 'rekening_asal', 'jumlah', 'nomor', 'uraian', 'keterangan']) ? '1' : '0' }}">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form id="ppd-ls-form"
                    action="{{ old('_form_action', route('ppd-ls.store')) }}"
                    method="POST"
                    data-store-url="{{ route('ppd-ls.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="ppd-ls-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_form_action" id="ppd-ls-form-action" value="{{ old('_form_action', route('ppd-ls.store')) }}">
                    <input type="hidden" name="_form_method" id="ppd-ls-form-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_editing_id" id="ppd-ls-editing-id" value="{{ old('_editing_id', '') }}">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 34px; height: 34px;">
                                <i class="ri-add-line fs-5"></i>
                            </span>
                            <div>
                                <h5 class="modal-title mb-0" id="modalPpdLsTitle">
                                    {{ old('_editing_id') ? 'Edit Pembayaran Langsung (LS)' : 'Tambah Pembayaran Langsung (LS)' }}
                                </h5>
                                <small class="text-muted">{{ $selectedUnit?->nama ?: Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Rekanan (Pihak Ketiga)</label>
                                <div class="d-flex gap-2">
                                    <div class="position-relative flex-grow-1">
                                        <input type="hidden" name="rekanan_id" id="ls-rekanan-id" value="{{ old('rekanan_id') }}">
                                        <input type="text"
                                            id="ls-rekanan-search"
                                            class="form-control"
                                            autocomplete="off"
                                            placeholder="Ketik nama rekanan...">
                                        <div id="ls-rekanan-dropdown" class="list-group position-absolute w-100 shadow-sm" style="z-index: 1060; max-height: 200px; overflow-y: auto; display: none;"></div>
                                    </div>
                                    <button type="button" class="btn btn-success text-nowrap" id="btnToggleQuickRekanan">
                                        <i class="ri-add-line"></i> Baru
                                    </button>
                                </div>
                                <div id="quick-rekanan-box" class="border rounded bg-light-subtle p-2 mt-2" style="display: none;">
                                    <div class="small fw-semibold mb-2">Tambah Rekanan Cepat</div>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <input type="text" id="qr-nama" class="form-control form-control-sm" placeholder="Nama Rekanan / CV / PT *">
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" id="qr-npwp" class="form-control form-control-sm" placeholder="NPWP (opsional)">
                                        </div>
                                        <div class="col-md-5">
                                            <input type="text" id="qr-bank" class="form-control form-control-sm" placeholder="Nama Bank (cth: BJB)">
                                        </div>
                                        <div class="col-md-5">
                                            <input type="text" id="qr-norek" class="form-control form-control-sm" placeholder="No. Rekening">
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <button type="button" id="btnSaveQuickRekanan" class="btn btn-sm btn-primary" data-store-url="{{ route('rekanan.store') }}">Simpan</button>
                                        </div>
                                    </div>
                                    <small id="qr-error" class="text-danger d-block mt-1" style="display: none;"></small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="ls-mode-rekening" class="form-label">Mode Pemilihan Kode Rekening</label>
                                <select id="ls-mode-rekening" name="mode_rekening" class="form-select">
                                    <option value="kode_rekening" @selected(old('mode_rekening', 'kode_rekening') === 'kode_rekening')>Kode Rekening</option>
                                    <option value="rincian_rba" @selected(old('mode_rekening') === 'rincian_rba')>Rincian RBA</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="ls-rekening-search" class="form-label">Kode Rekening Belanja</label>
                                <div class="position-relative">
                                    <input type="hidden" name="kode_rekening" id="ls-kode-rekening" value="{{ old('kode_rekening') }}">
                                    <input type="hidden" name="rencana_kebutuhan_id" id="ls-rencana-kebutuhan-id" value="{{ old('rencana_kebutuhan_id') }}">
                                    <input type="text"
                                        id="ls-rekening-search"
                                        class="form-control"
                                        autocomplete="off"
                                        placeholder="Ketik kode atau uraian rekening...">
                                    <div id="ls-rekening-dropdown" class="list-group position-absolute w-100 shadow-sm" style="z-index: 1060; max-height: 220px; overflow-y: auto; display: none;"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Inner Card: Tambah LS --}}
                        <div class="border rounded p-3 mb-3">
                            <h6 class="fw-bold mb-3" id="ls-inner-card-title">Tambah LS</h6>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="ls-tanggal-bayar" class="form-label">Tanggal Bayar</label>
                                    <input type="date"
                                        id="ls-tanggal-bayar"
                                        name="tanggal_bayar"
                                        class="form-control"
                                        min="{{ $tahunAktif }}-01-01"
                                        max="{{ $tahunAktif }}-12-31"
                                        value="{{ old('tanggal_bayar', $defaultTanggal) }}"
                                        required>
                                </div>
                                <div class="col-md-6">
                                    <label for="ls-rekening-asal" class="form-label">Rekening Sumber Dana</label>
                                    <select id="ls-rekening-asal" name="rekening_asal" class="form-select" required>
                                        <option value="">Pilih rekening sumber...</option>
                                        @foreach ($rekeningSumberOptions as $opt)
                                            <option value="{{ $opt['value'] }}" @selected(old('rekening_asal') === $opt['value'])>
                                                {{ $opt['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="ls-nominal" class="form-label">Nominal (Rp)</label>
                                    <input type="text"
                                        id="ls-nominal"
                                        name="jumlah"
                                        class="form-control"
                                        inputmode="numeric"
                                        placeholder="0"
                                        value="{{ old('jumlah', '0') }}"
                                        required>
                                </div>
                                <div class="col-md-6">
                                    <label for="ls-nomor" class="form-label">No SPPD</label>
                                    <input type="text"
                                        id="ls-nomor"
                                        name="nomor"
                                        class="form-control"
                                        maxlength="100"
                                        placeholder="Nomor otomatis saat disimpan..."
                                        value="{{ old('nomor') }}">
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="ls-uraian" class="form-label">Uraian</label>
                                    <textarea id="ls-uraian"
                                        name="uraian"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"
                                        placeholder="Masukkan uraian LS..."
                                        required>{{ old('uraian') }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="ls-keterangan" class="form-label">Keterangan</label>
                                    <textarea id="ls-keterangan"
                                        name="keterangan"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"
                                        placeholder="Keterangan tambahan (opsional)...">{{ old('keterangan') }}</textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Bottom Card: Potongan Pajak --}}
                        <div class="border rounded p-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                                <h6 class="fw-bold mb-0">Potongan Pajak</h6>
                                <small class="text-muted">
                                    Potongan: <strong id="ls-total-potongan">Rp 0</strong> |
                                    Netto Dibayar: <strong class="text-primary" id="ls-total-netto">Rp 0</strong>
                                </small>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    @foreach (['ppn', 'pph21', 'pph23'] as $taxKey)
                                        <div class="form-check mb-1">
                                            <input class="form-check-input ls-tax-check"
                                                type="checkbox"
                                                name="pajak_jenis[]"
                                                value="{{ $taxKey }}"
                                                id="ls-tax-{{ $taxKey }}"
                                                data-rate="{{ $taxRates[$taxKey]['rate'] }}">
                                            <label class="form-check-label d-flex justify-content-between" for="ls-tax-{{ $taxKey }}">
                                                <span>{{ $taxRates[$taxKey]['label'] }}</span>
                                                <small class="text-muted ls-tax-amount" id="ls-tax-amount-{{ $taxKey }}"></small>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="col-md-6">
                                    @foreach (['pajak_daerah', 'pph22'] as $taxKey)
                                        <div class="form-check mb-1">
                                            <input class="form-check-input ls-tax-check"
                                                type="checkbox"
                                                name="pajak_jenis[]"
                                                value="{{ $taxKey }}"
                                                id="ls-tax-{{ $taxKey }}"
                                                data-rate="{{ $taxRates[$taxKey]['rate'] }}">
                                            <label class="form-check-label d-flex justify-content-between" for="ls-tax-{{ $taxKey }}">
                                                <span>{{ $taxRates[$taxKey]['label'] }}</span>
                                                <small class="text-muted ls-tax-amount" id="ls-tax-amount-{{ $taxKey }}"></small>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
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

    {{-- ==================== MODAL KELOLA REKANAN ==================== --}}
    <div class="modal fade" id="modalKelolaRekanan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Kelola Rekanan (Pihak Ketiga)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="rekanan-manage-form" action="{{ route('rekanan.store') }}" method="POST" class="border rounded p-3 mb-3" data-store-url="{{ route('rekanan.store') }}">
                        @csrf
                        <input type="hidden" name="_method" id="rek-form-method" value="POST">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="small" id="rek-form-title">Tambah Rekanan Baru</strong>
                            <button type="button" id="rek-form-reset" class="btn btn-sm btn-link text-decoration-none p-0" style="display: none;">Reset ke Tambah Baru</button>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <input type="text" name="nama" id="rek-nama" class="form-control form-control-sm" placeholder="Nama Rekanan *" required>
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="npwp" id="rek-npwp" class="form-control form-control-sm" placeholder="NPWP">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="nama_bank" id="rek-bank" class="form-control form-control-sm" placeholder="Nama Bank">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="nomor_rekening" id="rek-norek" class="form-control form-control-sm" placeholder="Nomor Rekening">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="telepon" id="rek-telp" class="form-control form-control-sm" placeholder="Telepon">
                            </div>
                            <div class="col-md-9">
                                <input type="text" name="alamat" id="rek-alamat" class="form-control form-control-sm" placeholder="Alamat">
                            </div>
                            <div class="col-md-3 d-grid">
                                <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Rekanan</th>
                                    <th>NPWP</th>
                                    <th>Bank &amp; Rekening</th>
                                    <th style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rekanans as $rek)
                                    @php
                                        $rekPayload = [
                                            'id' => $rek->id,
                                            'update_url' => route('rekanan.update', $rek->id),
                                            'nama' => $rek->nama,
                                            'npwp' => $rek->npwp ?? '',
                                            'nama_bank' => $rek->nama_bank ?? '',
                                            'nomor_rekening' => $rek->nomor_rekening ?? '',
                                            'alamat' => $rek->alamat ?? '',
                                            'telepon' => $rek->telepon ?? '',
                                        ];
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $rek->nama }}</div>
                                            @if ($rek->alamat || $rek->telepon)
                                                <small class="text-muted">{{ trim(($rek->alamat ?? '') . ($rek->telepon ? ' | ' . $rek->telepon : '')) }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $rek->npwp ?: '-' }}</td>
                                        <td>{{ trim(($rek->nama_bank ?: '-') . ($rek->nomor_rekening ? ' - ' . $rek->nomor_rekening : '')) }}</td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button type="button" class="btn btn-sm btn-warning edit-rekanan-btn" data-record='@json($rekPayload)' title="Edit">
                                                    <i class="ri-edit-box-line"></i>
                                                </button>
                                                <form action="{{ route('rekanan.destroy', $rek->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Hapus rekanan ini?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="ri-delete-bin-2-line"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data rekanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL PROSES / EDIT OPD-LS ==================== --}}
    <div class="modal fade" id="modalOpdLs" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="opd-ls-form" action="{{ route('opd-ls.store') }}" method="POST" data-store-url="{{ route('opd-ls.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="opd-ls-method" value="POST">
                    <input type="hidden" name="ppd_ls_id" id="opd-ls-ppd-id" value="">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div>
                            <h5 class="modal-title mb-0" id="modalOpdLsTitle">Proses Otorisasi (OPD-LS)</h5>
                            <small class="text-muted">{{ $selectedUnit?->nama ?: Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="border rounded bg-light-subtle p-3 mb-3 small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span>SPPD: <code id="opd-ls-summary-sppd">-</code> | Rekanan: <strong id="opd-ls-summary-rekanan">-</strong></span>
                                <span class="fw-bold text-primary fs-6" id="opd-ls-summary-jumlah">Rp 0</span>
                            </div>
                            <div class="text-body-secondary" id="opd-ls-summary-uraian">-</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label for="opd-ls-nomor" class="form-label">No OPD-LS</label>
                                <input type="text" id="opd-ls-nomor" name="nomor" class="form-control" maxlength="100" placeholder="Nomor otomatis saat disimpan...">
                            </div>
                            <div class="col-md-5">
                                <label for="opd-ls-tanggal" class="form-label">Tanggal OPD</label>
                                <input type="date" id="opd-ls-tanggal" name="tanggal_opd" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31" value="{{ $defaultTanggal }}" required>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="opd-ls-dba" class="form-label">No DBA (opsional)</label>
                                <input type="text" id="opd-ls-dba" name="nomor_dba" class="form-control" maxlength="100" placeholder="Masukkan nomor DBA bila ada...">
                            </div>
                            <div class="col-md-5">
                                <label for="opd-ls-tanggal-dba" class="form-label">Tanggal DBA (opsional)</label>
                                <input type="date" id="opd-ls-tanggal-dba" name="tanggal_dba" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31">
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

    {{-- ==================== MODAL PROSES / EDIT SPD-LS ==================== --}}
    <div class="modal fade" id="modalSpdLs" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="spd-ls-form" action="{{ route('spd-ls.store') }}" method="POST" data-store-url="{{ route('spd-ls.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="spd-ls-method" value="POST">
                    <input type="hidden" name="opd_ls_id" id="spd-ls-opd-id" value="">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div>
                            <h5 class="modal-title mb-0" id="modalSpdLsTitle">Proses Pencairan (SPD-LS)</h5>
                            <small class="text-muted">{{ $selectedUnit?->nama ?: Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="border rounded bg-light-subtle p-3 mb-3 small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span>No OPD: <code id="spd-ls-summary-opd">-</code> | Rekanan: <strong id="spd-ls-summary-rekanan">-</strong></span>
                                <span class="fw-bold text-primary fs-6" id="spd-ls-summary-jumlah">Rp 0</span>
                            </div>
                            <div class="text-body-secondary" id="spd-ls-summary-uraian">-</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="spd-ls-nomor" class="form-label">No SPD-LS</label>
                                <input type="text" id="spd-ls-nomor" name="nomor" class="form-control" maxlength="100" placeholder="Nomor otomatis saat disimpan...">
                            </div>
                            <div class="col-md-5">
                                <label for="spd-ls-tanggal" class="form-label">Tanggal SPD</label>
                                <input type="date" id="spd-ls-tanggal" name="tanggal_spd" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31" value="{{ $defaultTanggal }}" required>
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

            let REKANANS = @json($rekanansJs);
            const KODE_REKENING_OPTIONS = @json($kodeRekeningOptions);
            const RINCIAN_RBA_OPTIONS = @json($rincianRbaOptions);
            const DEFAULT_TANGGAL = @json($defaultTanggal);
            const CSRF_TOKEN = @json(csrf_token());

            function formatRpDigits(val) {
                const text = String(val ?? '').trim();
                if (text === '') return '';
                const clean = text.replace(/\./g, '').replace(/[^0-9]/g, '').replace(/^0+(?=\d)/, '');
                return clean === '' ? '0' : clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            // Stage tab pill active style sync & live search filter
            document.querySelectorAll('#lsStageTabs button[data-bs-toggle="tab"]').forEach((btn) => {
                btn.addEventListener('shown.bs.tab', () => {
                    document.querySelectorAll('#lsStageTabs button').forEach((b) => {
                        b.classList.toggle('btn-outline-primary', b === btn);
                        b.classList.toggle('btn-outline-secondary', b !== btn);
                    });
                });
            });

            document.getElementById('ls-search-input')?.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                document.querySelectorAll('.ls-filter-table tbody tr.ls-data-row').forEach((tr) => {
                    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });

            // Rekanan Combobox
            const rekananIdInput = document.getElementById('ls-rekanan-id');
            const rekananSearch = document.getElementById('ls-rekanan-search');
            const rekananDropdown = document.getElementById('ls-rekanan-dropdown');

            function renderRekananDropdown(keyword = '') {
                const q = keyword.trim().toLowerCase();
                const list = REKANANS.filter(r =>
                    r.nama.toLowerCase().includes(q) || (r.npwp || '').toLowerCase().includes(q)
                ).slice(0, 30);

                rekananDropdown.innerHTML = '';
                if (!list.length) {
                    const empty = document.createElement('div');
                    empty.className = 'list-group-item small text-muted';
                    empty.textContent = 'Rekanan tidak ditemukan. Klik "+ Baru" untuk menambah.';
                    rekananDropdown.appendChild(empty);
                } else {
                    list.forEach((r) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'list-group-item list-group-item-action py-2 small';
                        btn.innerHTML = `<div class="fw-semibold"></div><small class="text-muted"></small>`;
                        btn.querySelector('div').textContent = r.nama;
                        btn.querySelector('small').textContent = [r.npwp, r.nama_bank, r.nomor_rekening].filter(Boolean).join(' • ') || 'Tanpa info bank';
                        btn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            rekananIdInput.value = String(r.id);
                            rekananSearch.value = r.nama;
                            rekananDropdown.style.display = 'none';
                        });
                        rekananDropdown.appendChild(btn);
                    });
                }
                rekananDropdown.style.display = 'block';
            }

            rekananSearch?.addEventListener('focus', () => renderRekananDropdown(rekananSearch.value));
            rekananSearch?.addEventListener('input', () => {
                rekananIdInput.value = '';
                renderRekananDropdown(rekananSearch.value);
            });
            rekananSearch?.addEventListener('blur', () => {
                setTimeout(() => { rekananDropdown.style.display = 'none'; }, 180);
            });

            // Quick add Rekanan inside modal
            const quickBox = document.getElementById('quick-rekanan-box');
            const qrErr = document.getElementById('qr-error');
            document.getElementById('btnToggleQuickRekanan')?.addEventListener('click', () => {
                quickBox.style.display = quickBox.style.display === 'none' ? '' : 'none';
            });

            document.getElementById('btnSaveQuickRekanan')?.addEventListener('click', async function () {
                const nama = document.getElementById('qr-nama').value.trim();
                if (!nama) {
                    qrErr.textContent = 'Nama rekanan wajib diisi.';
                    qrErr.style.display = 'block';
                    return;
                }
                qrErr.style.display = 'none';
                this.disabled = true;

                try {
                    const res = await fetch(this.dataset.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                        },
                        body: JSON.stringify({
                            nama,
                            npwp: document.getElementById('qr-npwp').value.trim(),
                            nama_bank: document.getElementById('qr-bank').value.trim(),
                            nomor_rekening: document.getElementById('qr-norek').value.trim(),
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        throw new Error(data.message || 'Gagal menambah rekanan.');
                    }
                    REKANANS.push(data.rekanan);
                    rekananIdInput.value = String(data.rekanan.id);
                    rekananSearch.value = data.rekanan.nama;
                    ['qr-nama', 'qr-npwp', 'qr-bank', 'qr-norek'].forEach(id => { document.getElementById(id).value = ''; });
                    quickBox.style.display = 'none';
                } catch (err) {
                    qrErr.textContent = err.message;
                    qrErr.style.display = 'block';
                } finally {
                    this.disabled = false;
                }
            });

            // Kode Rekening / Rincian RBA Searchable Selector
            const modeSelect = document.getElementById('ls-mode-rekening');
            const kodeRekHidden = document.getElementById('ls-kode-rekening');
            const rbaIdHidden = document.getElementById('ls-rencana-kebutuhan-id');
            const rekSearch = document.getElementById('ls-rekening-search');
            const rekDropdown = document.getElementById('ls-rekening-dropdown');
            const uraianInput = document.getElementById('ls-uraian');

            function renderRekeningDropdown(keyword = '') {
                const source = modeSelect.value === 'rincian_rba' ? RINCIAN_RBA_OPTIONS : KODE_REKENING_OPTIONS;
                const q = keyword.trim().toLowerCase();
                const list = source.filter(opt =>
                    opt.kode.toLowerCase().includes(q) || opt.uraian.toLowerCase().includes(q)
                ).slice(0, 40);

                rekDropdown.innerHTML = '';
                if (!list.length) {
                    const empty = document.createElement('div');
                    empty.className = 'list-group-item small text-muted';
                    empty.textContent = 'Kode rekening tidak ditemukan.';
                    rekDropdown.appendChild(empty);
                } else {
                    list.forEach((opt) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'list-group-item list-group-item-action py-2 small';
                        btn.innerHTML = `<div class="d-flex justify-content-between"><code class="fw-semibold"></code><span class="text-muted"></span></div><div></div>`;
                        btn.querySelector('code').textContent = opt.kode;
                        btn.querySelector('span').textContent = opt.pagu > 0 ? 'Pagu: Rp ' + Number(opt.pagu).toLocaleString('id-ID') : '';
                        btn.children[1].textContent = opt.uraian;
                        btn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            kodeRekHidden.value = opt.kode;
                            rbaIdHidden.value = opt.rba_id ? String(opt.rba_id) : '';
                            rekSearch.value = opt.kode + ' - ' + opt.uraian;
                            if (opt.item_uraian && !uraianInput.value.trim()) {
                                uraianInput.value = opt.item_uraian;
                            }
                            rekDropdown.style.display = 'none';
                        });
                        rekDropdown.appendChild(btn);
                    });
                }
                rekDropdown.style.display = 'block';
            }

            rekSearch?.addEventListener('focus', () => renderRekeningDropdown(rekSearch.value));
            rekSearch?.addEventListener('input', () => {
                kodeRekHidden.value = '';
                rbaIdHidden.value = '';
                renderRekeningDropdown(rekSearch.value);
            });
            rekSearch?.addEventListener('blur', () => {
                setTimeout(() => { rekDropdown.style.display = 'none'; }, 180);
            });
            modeSelect?.addEventListener('change', () => {
                kodeRekHidden.value = '';
                rbaIdHidden.value = '';
                rekSearch.value = '';
            });

            // Nominal & Potongan Pajak Calculation
            const nominalInput = document.getElementById('ls-nominal');
            const totalPotSpan = document.getElementById('ls-total-potongan');
            const totalNettoSpan = document.getElementById('ls-total-netto');

            function recalcTaxes() {
                const nominal = parseInt((nominalInput?.value || '0').replace(/\./g, ''), 10) || 0;
                let totalPot = 0;

                document.querySelectorAll('.ls-tax-check').forEach((cb) => {
                    const rate = parseFloat(cb.dataset.rate || '0');
                    const amt = cb.checked ? Math.round(nominal * rate) : 0;
                    const amtEl = document.getElementById('ls-tax-amount-' + cb.value);
                    if (amtEl) {
                        amtEl.textContent = cb.checked && amt > 0 ? 'Rp ' + amt.toLocaleString('id-ID') : '';
                    }
                    totalPot += amt;
                });

                totalPot = Math.min(nominal, totalPot);
                const netto = Math.max(0, nominal - totalPot);
                totalPotSpan.textContent = 'Rp ' + totalPot.toLocaleString('id-ID');
                totalNettoSpan.textContent = 'Rp ' + netto.toLocaleString('id-ID');
            }

            nominalInput?.addEventListener('input', function () {
                this.value = formatRpDigits(this.value);
                recalcTaxes();
            });
            document.querySelectorAll('.ls-tax-check').forEach((cb) => {
                cb.addEventListener('change', recalcTaxes);
            });

            // Open Tambah / Edit LS Modal
            const modalEl = document.getElementById('modalPpdLs');
            const modalTitle = document.getElementById('modalPpdLsTitle');
            const innerTitle = document.getElementById('ls-inner-card-title');
            const lsForm = document.getElementById('ppd-ls-form');
            const lsMethod = document.getElementById('ppd-ls-method');
            const lsActionHidden = document.getElementById('ppd-ls-form-action');
            const lsMethodHidden = document.getElementById('ppd-ls-form-method');
            const lsEditingId = document.getElementById('ppd-ls-editing-id');
            const lsTanggalBayar = document.getElementById('ls-tanggal-bayar');
            const lsRekAsal = document.getElementById('ls-rekening-asal');
            const lsNomor = document.getElementById('ls-nomor');
            const lsKet = document.getElementById('ls-keterangan');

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

            function openLsModal(record = null) {
                quickBox.style.display = 'none';
                if (record) {
                    modalTitle.textContent = 'Edit Pembayaran Langsung (LS)';
                    innerTitle.textContent = 'Edit LS';
                    lsForm.action = record.update_url;
                    lsMethod.value = 'PUT';
                    lsActionHidden.value = record.update_url;
                    lsMethodHidden.value = 'PUT';
                    lsEditingId.value = String(record.id || '');

                    rekananIdInput.value = record.rekanan_id ? String(record.rekanan_id) : '';
                    rekananSearch.value = record.rekanan_nama || '';
                    modeSelect.value = record.mode_rekening || 'kode_rekening';
                    kodeRekHidden.value = record.kode_rekening || '';
                    rbaIdHidden.value = record.rencana_kebutuhan_id ? String(record.rencana_kebutuhan_id) : '';
                    rekSearch.value = record.kode_rekening || '';

                    lsTanggalBayar.value = record.tanggal_bayar || DEFAULT_TANGGAL;
                    ensureOption(lsRekAsal, record.rekening_asal, record.rekening_asal_label);
                    nominalInput.value = formatRpDigits(record.jumlah || '0');
                    lsNomor.value = record.nomor || '';
                    uraianInput.value = record.uraian || '';
                    lsKet.value = record.keterangan || '';

                    const keys = new Set(record.pajak_keys || []);
                    document.querySelectorAll('.ls-tax-check').forEach((cb) => {
                        cb.checked = keys.has(cb.value);
                    });
                } else {
                    modalTitle.textContent = 'Tambah Pembayaran Langsung (LS)';
                    innerTitle.textContent = 'Tambah LS';
                    lsForm.action = lsForm.dataset.storeUrl;
                    lsMethod.value = 'POST';
                    lsActionHidden.value = lsForm.dataset.storeUrl;
                    lsMethodHidden.value = 'POST';
                    lsEditingId.value = '';

                    rekananIdInput.value = '';
                    rekananSearch.value = '';
                    modeSelect.value = 'kode_rekening';
                    kodeRekHidden.value = '';
                    rbaIdHidden.value = '';
                    rekSearch.value = '';

                    lsTanggalBayar.value = DEFAULT_TANGGAL;
                    lsRekAsal.value = '';
                    nominalInput.value = '0';
                    lsNomor.value = '';
                    uraianInput.value = '';
                    lsKet.value = '';

                    document.querySelectorAll('.ls-tax-check').forEach((cb) => {
                        cb.checked = false;
                    });
                }

                recalcTaxes();
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            document.getElementById('btnLsBaru')?.addEventListener('click', () => openLsModal(null));
            document.querySelectorAll('.edit-ppd-ls-btn').forEach((btn) => {
                btn.addEventListener('click', () => openLsModal(JSON.parse(btn.dataset.record)));
            });
            if (modalEl?.dataset?.openOnLoad === '1') {
                recalcTaxes();
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            // Manage Rekanan Modal Edit/Reset
            const rekManageForm = document.getElementById('rekanan-manage-form');
            const rekFormMethod = document.getElementById('rek-form-method');
            const rekFormTitle = document.getElementById('rek-form-title');
            const rekFormReset = document.getElementById('rek-form-reset');

            function resetRekForm() {
                rekManageForm.action = rekManageForm.dataset.storeUrl;
                rekFormMethod.value = 'POST';
                rekFormTitle.textContent = 'Tambah Rekanan Baru';
                rekFormReset.style.display = 'none';
                ['rek-nama', 'rek-npwp', 'rek-bank', 'rek-norek', 'rek-telp', 'rek-alamat'].forEach(id => {
                    document.getElementById(id).value = '';
                });
            }
            rekFormReset?.addEventListener('click', resetRekForm);
            document.querySelectorAll('.edit-rekanan-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const rec = JSON.parse(btn.dataset.record);
                    rekManageForm.action = rec.update_url;
                    rekFormMethod.value = 'PUT';
                    rekFormTitle.textContent = 'Edit Rekanan: ' + rec.nama;
                    rekFormReset.style.display = '';
                    document.getElementById('rek-nama').value = rec.nama || '';
                    document.getElementById('rek-npwp').value = rec.npwp || '';
                    document.getElementById('rek-bank').value = rec.nama_bank || '';
                    document.getElementById('rek-norek').value = rec.nomor_rekening || '';
                    document.getElementById('rek-telp').value = rec.telepon || '';
                    document.getElementById('rek-alamat').value = rec.alamat || '';
                });
            });

            // OPD-LS Modal
            const opdModalEl = document.getElementById('modalOpdLs');
            const opdForm = document.getElementById('opd-ls-form');
            const opdTitle = document.getElementById('modalOpdLsTitle');
            const opdMethod = document.getElementById('opd-ls-method');
            const opdPpdId = document.getElementById('opd-ls-ppd-id');
            const opdNomor = document.getElementById('opd-ls-nomor');
            const opdTanggal = document.getElementById('opd-ls-tanggal');
            const opdDba = document.getElementById('opd-ls-dba');
            const opdTanggalDba = document.getElementById('opd-ls-tanggal-dba');

            function openOpdLsModal(rec, isEdit = false) {
                document.getElementById('opd-ls-summary-sppd').textContent = rec.nomor || '-';
                document.getElementById('opd-ls-summary-rekanan').textContent = rec.rekanan_nama || '-';
                document.getElementById('opd-ls-summary-jumlah').textContent = 'Rp ' + formatRpDigits(rec.jumlah || '0');
                document.getElementById('opd-ls-summary-uraian').textContent = (rec.kode_rekening ? rec.kode_rekening + ' — ' : '') + (rec.uraian || '-');

                if (isEdit) {
                    opdTitle.textContent = 'Edit Otorisasi (OPD-LS)';
                    opdForm.action = rec.update_url;
                    opdMethod.value = 'PUT';
                    opdPpdId.value = String(rec.id || '');
                    opdNomor.value = rec.no_opd || '';
                    opdTanggal.value = rec.tanggal_opd || DEFAULT_TANGGAL;
                    opdDba.value = rec.nomor_dba || '';
                    opdTanggalDba.value = rec.tanggal_dba || '';
                } else {
                    opdTitle.textContent = 'Proses Otorisasi (OPD-LS)';
                    opdForm.action = opdForm.dataset.storeUrl;
                    opdMethod.value = 'POST';
                    opdPpdId.value = String(rec.id || '');
                    opdNomor.value = '';
                    opdTanggal.value = DEFAULT_TANGGAL;
                    opdDba.value = '';
                    opdTanggalDba.value = '';
                }
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(opdModalEl).show();
            }

            document.querySelectorAll('.proses-opd-ls-btn').forEach((btn) => {
                btn.addEventListener('click', () => openOpdLsModal(JSON.parse(btn.dataset.record), false));
            });
            document.querySelectorAll('.edit-opd-ls-btn').forEach((btn) => {
                btn.addEventListener('click', () => openOpdLsModal(JSON.parse(btn.dataset.record), true));
            });

            // SPD-LS Modal
            const spdModalEl = document.getElementById('modalSpdLs');
            const spdForm = document.getElementById('spd-ls-form');
            const spdTitle = document.getElementById('modalSpdLsTitle');
            const spdMethod = document.getElementById('spd-ls-method');
            const spdOpdId = document.getElementById('spd-ls-opd-id');
            const spdNomor = document.getElementById('spd-ls-nomor');
            const spdTanggal = document.getElementById('spd-ls-tanggal');

            function openSpdLsModal(rec, isEdit = false) {
                document.getElementById('spd-ls-summary-opd').textContent = rec.no_opd || '-';
                document.getElementById('spd-ls-summary-rekanan').textContent = rec.rekanan_nama || '-';
                document.getElementById('spd-ls-summary-jumlah').textContent = 'Rp ' + formatRpDigits(rec.jumlah || '0');
                document.getElementById('spd-ls-summary-uraian').textContent = (rec.kode_rekening ? rec.kode_rekening + ' — ' : '') + (rec.uraian || '-');

                if (isEdit) {
                    spdTitle.textContent = 'Edit Pencairan (SPD-LS)';
                    spdForm.action = rec.update_url;
                    spdMethod.value = 'PUT';
                    spdOpdId.value = String(rec.id || '');
                    spdNomor.value = rec.no_spd || '';
                    spdTanggal.value = rec.tanggal_spd || DEFAULT_TANGGAL;
                } else {
                    spdTitle.textContent = 'Proses Pencairan (SPD-LS)';
                    spdForm.action = spdForm.dataset.storeUrl;
                    spdMethod.value = 'POST';
                    spdOpdId.value = String(rec.id || '');
                    spdNomor.value = '';
                    spdTanggal.value = DEFAULT_TANGGAL;
                }
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(spdModalEl).show();
            }

            document.querySelectorAll('.proses-spd-ls-btn').forEach((btn) => {
                btn.addEventListener('click', () => openSpdLsModal(JSON.parse(btn.dataset.record), false));
            });
            document.querySelectorAll('.edit-spd-ls-btn').forEach((btn) => {
                btn.addEventListener('click', () => openSpdLsModal(JSON.parse(btn.dataset.record), true));
            });
        }());
    </script>
@endsection
