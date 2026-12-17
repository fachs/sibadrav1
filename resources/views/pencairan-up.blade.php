@extends('layouts.vertical', ['title' => 'Pencairan UP', 'subTitle' => 'UP'])

@section('content')
    @php
        $tahunAktif = $tahun ?? \App\Support\TahunAnggaran::selected();
        $rekeningAsalOptions = $rekeningAsalOptions ?? [];
        $rekeningTujuanOptions = $rekeningTujuanOptions ?? [];
        $defaultTanggalSppd = $defaultTanggalSppd ?? sprintf('%04d-01-01', $tahunAktif);
        $defaultJumlahUp = !empty($penetapanUp) ? number_format((float) $penetapanUp->besaran_up, 0, ',', '.') : '0';
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">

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

                    {{-- Tab Navigation --}}
                    <ul class="nav nav-tabs" id="tabPencairanUp" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ request('tab', 'ppd') === 'ppd' ? 'active' : '' }}" id="tab-ppd" data-bs-toggle="tab" data-bs-target="#pane-ppd" type="button" role="tab">
                                <i class="ri-file-text-line me-1"></i> PPD-UP
                                <span class="badge bg-primary ms-1">{{ $ppdUps->count() }}</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ request('tab') === 'opd' ? 'active' : '' }}" id="tab-opd" data-bs-toggle="tab" data-bs-target="#pane-opd" type="button" role="tab">
                                <i class="ri-file-check-line me-1"></i> OPD-UP
                                <span class="badge bg-success ms-1">{{ $opdUps->count() }}</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ request('tab') === 'spd' ? 'active' : '' }}" id="tab-spd" data-bs-toggle="tab" data-bs-target="#pane-spd" type="button" role="tab">
                                <i class="ri-file-download-line me-1"></i> SPD-UP
                                <span class="badge bg-warning text-dark ms-1">{{ $spdUps->count() }}</span>
                            </button>
                        </li>
                    </ul>

                    {{-- Tab Content --}}
                    <div class="tab-content border border-top-0 rounded-bottom p-3" id="tabPencairanUpContent">

                        {{-- ==================== TAB PPD-UP ==================== --}}
                        <div class="tab-pane fade {{ request('tab', 'ppd') === 'ppd' ? 'show active' : '' }}" id="pane-ppd" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0 fw-bold">Permintaan Pencairan Dana UP</h6>
                                @if(Auth::user()->hasRole('Bendahara Pengeluaran'))
                                <button type="button" class="btn btn-primary btn-sm" id="btnTambahPpdUp">
                                    <i class="ri-add-line"></i> Buat Pengajuan UP
                                </button>
                                @endif
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-sm align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>No SPPD</th>
                                            <th>Tanggal SPPD</th>
                                            <th style="min-width: 280px;">Uraian</th>
                                            <th>Rekening Asal</th>
                                            <th>Rekening Tujuan</th>
                                            <th class="text-end">Jumlah UP</th>
                                            <th style="width: 120px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($ppdUps as $item)
                                            @php
                                                $tglSppd = $item->tanggal_sppd ?: $item->tanggal_sk;
                                                $rekAsalVal = $item->rekening_asal_id
                                                    ? 'id:' . $item->rekening_asal_id
                                                    : ($item->bank_asal ? 'jenis:' . $item->bank_asal : '');
                                                $rekTujuanVal = $item->rekening_tujuan_id
                                                    ? 'id:' . $item->rekening_tujuan_id
                                                    : ($item->bank_tujuan ? 'jenis:' . $item->bank_tujuan : '');

                                                $editPayload = [
                                                    'id' => $item->id,
                                                    'update_url' => route('ppd-up.update', $item->id),
                                                    'nomor' => $item->nomor,
                                                    'uraian' => $item->uraian ?: ($item->peruntukkan ?? ''),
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
                                                    'no_dba' => $item->no_dba ?? '',
                                                    'tanggal_dba' => $item->tanggal_dba ?? '',
                                                ]);
                                            @endphp
                                            <tr>
                                                <td class="text-nowrap"><code>{{ $item->nomor }}</code></td>
                                                <td class="text-nowrap">{{ $tglSppd ? \Carbon\Carbon::parse($tglSppd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                                <td>
                                                    <div>{{ $item->uraian ?: ($item->peruntukkan ?: '-') }}</div>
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
                                                <td>
                                                    <div class="d-flex gap-1 flex-nowrap">
                                                        <a href="{{ route('ppd-up.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh">
                                                            <i class="ri-file-download-line"></i>
                                                        </a>
                                                        @if(Auth::user()->hasRole('Bendahara Pengeluaran') && !$item->no_opd)
                                                        <button type="button"
                                                            class="btn btn-sm btn-warning edit-ppd-up-btn"
                                                            data-record='@json($editPayload)'
                                                            title="Edit">
                                                            <i class="ri-edit-box-line"></i>
                                                        </button>
                                                        @endif
                                                        @if(Auth::user()->hasRole('Pejabat Keuangan') && !$item->no_opd)
                                                        <button type="button"
                                                            class="btn btn-sm btn-info proses-opd-btn"
                                                            data-record='@json($prosesOpdPayload)'
                                                            title="Proses ke OPD">
                                                            <i class="ri-arrow-right-circle-line"></i> OPD
                                                        </button>
                                                        @endif
                                                        @if(Auth::user()->hasRole('Bendahara Pengeluaran') && !$item->no_opd)
                                                        <form action="{{ route('ppd-up.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Yakin ingin menghapus?">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="ri-delete-bin-2-line"></i></button>
                                                        </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="text-center">Data PPD-UP belum tersedia.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ==================== TAB OPD-UP ==================== --}}
                        <div class="tab-pane fade {{ request('tab') === 'opd' ? 'show active' : '' }}" id="pane-opd" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0 fw-bold">Otorisasi Pencairan Dana UP</h6>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-sm align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>No OPD-UP</th>
                                            <th>Tanggal OPD</th>
                                            <th>No SPPD</th>
                                            <th style="min-width: 280px;">Uraian</th>
                                            <th>Rekening Asal</th>
                                            <th>Rekening Tujuan</th>
                                            <th class="text-end">Jumlah UP</th>
                                            <th style="width: 145px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($opdUps as $item)
                                            @php
                                                $tglOpd = $item->tanggal_opd ?: ($item->tanggal_dba ?: $item->tanggal_sk);
                                                $opdPayload = [
                                                    'id' => $item->id,
                                                    'update_url' => route('opd-up.update', $item->id),
                                                    'nomor' => $item->nomor,
                                                    'uraian' => $item->uraian ?: ($item->peruntukkan ?? ''),
                                                    'rekening_asal_label' => trim(($item->bank_asal ?? '') . ($item->no_rek && $item->no_rek !== '-' ? ' (' . $item->no_rek . ')' : '')),
                                                    'rekening_tujuan_label' => trim(($item->bank_tujuan ?? '') . ($item->no_rek_tujuan && $item->no_rek_tujuan !== '-' ? ' (' . $item->no_rek_tujuan . ')' : '')),
                                                    'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                                    'no_opd' => $item->no_opd ?? '',
                                                    'tanggal_opd' => $tglOpd ? \Carbon\Carbon::parse($tglOpd)->format('Y-m-d') : $defaultTanggalSppd,
                                                    'no_dba' => $item->no_dba ?? '',
                                                    'tanggal_dba' => $item->tanggal_dba ? \Carbon\Carbon::parse($item->tanggal_dba)->format('Y-m-d') : '',
                                                    'no_spd' => $item->no_spd ?? '',
                                                    'tanggal_spd' => $item->tanggal_spd ? \Carbon\Carbon::parse($item->tanggal_spd)->format('Y-m-d') : $defaultTanggalSppd,
                                                ];
                                            @endphp
                                            <tr>
                                                <td class="text-nowrap"><code>{{ $item->no_opd ?: '-' }}</code></td>
                                                <td class="text-nowrap">{{ $tglOpd ? \Carbon\Carbon::parse($tglOpd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                                <td class="text-nowrap"><code>{{ $item->nomor }}</code></td>
                                                <td>
                                                    <div>{{ $item->uraian ?: ($item->peruntukkan ?: '-') }}</div>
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
                                                <td>
                                                    <div class="d-flex gap-1 flex-nowrap">
                                                        @if(Auth::user()->hasRole('Kepala Puskesmas') && !$item->no_spd)
                                                        <button type="button"
                                                            class="btn btn-sm btn-info proses-spd-btn"
                                                            data-record='@json($opdPayload)'
                                                            title="Proses ke SPD">
                                                            <i class="ri-arrow-right-circle-line"></i> SPD
                                                        </button>
                                                        @endif
                                                        <a href="{{ route('opd-up.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh">
                                                            <i class="ri-file-download-line"></i>
                                                        </a>
                                                        @if(Auth::user()->hasRole('Pejabat Keuangan') && !$item->no_spd)
                                                        <button type="button"
                                                            class="btn btn-sm btn-warning edit-opd-up-btn"
                                                            data-record='@json($opdPayload)'
                                                            title="Edit OPD-UP">
                                                            <i class="ri-edit-box-line"></i>
                                                        </button>
                                                        <form action="{{ route('opd-up.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Kembalikan pengajuan ini ke PPD-UP?">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus OPD-UP"><i class="ri-delete-bin-2-line"></i></button>
                                                        </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="8" class="text-center">Data OPD-UP belum tersedia.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ==================== TAB SPD-UP ==================== --}}
                        <div class="tab-pane fade {{ request('tab') === 'spd' ? 'show active' : '' }}" id="pane-spd" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0 fw-bold">Surat Pencairan Dana UP</h6>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-sm align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>No SPD-UP</th>
                                            <th>Tanggal SPD</th>
                                            <th>No OPD-UP</th>
                                            <th style="min-width: 280px;">Uraian</th>
                                            <th>Rekening Asal</th>
                                            <th>Rekening Tujuan</th>
                                            <th class="text-end">Jumlah UP</th>
                                            <th style="width: 120px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($spdUps as $item)
                                            @php
                                                $tglSpd = $item->tanggal_spd ?: ($item->tanggal_opd ?: $item->tanggal_sk);
                                                $spdPayload = [
                                                    'id' => $item->id,
                                                    'update_url' => route('spd-up.update', $item->id),
                                                    'nomor' => $item->nomor,
                                                    'uraian' => $item->uraian ?: ($item->peruntukkan ?? ''),
                                                    'rekening_asal_label' => trim(($item->bank_asal ?? '') . ($item->no_rek && $item->no_rek !== '-' ? ' (' . $item->no_rek . ')' : '')),
                                                    'rekening_tujuan_label' => trim(($item->bank_tujuan ?? '') . ($item->no_rek_tujuan && $item->no_rek_tujuan !== '-' ? ' (' . $item->no_rek_tujuan . ')' : '')),
                                                    'jumlah' => (string) ((int) round((float) $item->jumlah)),
                                                    'no_opd' => $item->no_opd ?? '',
                                                    'no_spd' => $item->no_spd ?? '',
                                                    'tanggal_spd' => $tglSpd ? \Carbon\Carbon::parse($tglSpd)->format('Y-m-d') : $defaultTanggalSppd,
                                                ];
                                            @endphp
                                            <tr>
                                                <td class="text-nowrap"><code>{{ $item->no_spd ?: '-' }}</code></td>
                                                <td class="text-nowrap">{{ $tglSpd ? \Carbon\Carbon::parse($tglSpd)->locale('id')->translatedFormat('d F Y') : '-' }}</td>
                                                <td class="text-nowrap"><code>{{ $item->no_opd ?: '-' }}</code></td>
                                                <td>
                                                    <div>{{ $item->uraian ?: ($item->peruntukkan ?: '-') }}</div>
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
                                                <td>
                                                    <div class="d-flex gap-1 flex-nowrap">
                                                        <a href="{{ route('spd-up.unduh-surat', $item->id) }}" class="btn btn-sm btn-success" title="Unduh">
                                                            <i class="ri-file-download-line"></i>
                                                        </a>
                                                        @if(Auth::user()->hasRole('Kepala Puskesmas'))
                                                        <button type="button"
                                                            class="btn btn-sm btn-warning edit-spd-up-btn"
                                                            data-record='@json($spdPayload)'
                                                            title="Edit SPD-UP">
                                                            <i class="ri-edit-box-line"></i>
                                                        </button>
                                                        <form action="{{ route('spd-up.destroy', $item->id) }}" method="POST" class="d-inline" data-confirm-delete data-confirm-message="Kembalikan pengajuan ini ke OPD-UP?">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus SPD-UP"><i class="ri-delete-bin-2-line"></i></button>
                                                        </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="8" class="text-center">Data SPD-UP belum tersedia.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>{{-- end tab-content --}}
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL TAMBAH / EDIT PPD-UP ==================== --}}
    <div class="modal fade"
        id="modalPpdUp"
        tabindex="-1"
        aria-labelledby="modalPpdUpTitle"
        aria-hidden="true"
        data-open-on-load="{{ $errors->hasAny(['nomor', 'uraian', 'rekening_asal', 'rekening_tujuan', 'jumlah', 'tanggal_sppd', 'keterangan']) ? '1' : '0' }}">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="ppd-up-form"
                    action="{{ old('_form_action', route('ppd-up.store')) }}"
                    method="POST"
                    data-store-url="{{ route('ppd-up.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="ppd-up-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_form_action" id="ppd-up-form-action" value="{{ old('_form_action', route('ppd-up.store')) }}">
                    <input type="hidden" name="_form_method" id="ppd-up-form-method" value="{{ old('_form_method', 'POST') }}">
                    <input type="hidden" name="_editing_id" id="ppd-up-editing-id" value="{{ old('_editing_id', '') }}">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 34px; height: 34px;">
                                <i class="ri-add-line fs-5"></i>
                            </span>
                            <div>
                                <h5 class="modal-title mb-0" id="modalPpdUpTitle">
                                    {{ old('_editing_id') ? 'Edit Uang Persediaan (UP)' : 'Tambah Uang Persediaan (UP)' }}
                                </h5>
                                <small class="text-muted">{{ Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="mb-3">
                            <label for="ppd-up-nomor" class="form-label">No SPPD</label>
                            <input type="text"
                                id="ppd-up-nomor"
                                name="nomor"
                                class="form-control"
                                maxlength="100"
                                placeholder="Nomor otomatis saat disimpan..."
                                value="{{ old('nomor') }}">
                        </div>

                        <div class="mb-3">
                            <label for="ppd-up-uraian" class="form-label">Uraian</label>
                            <textarea id="ppd-up-uraian"
                                name="uraian"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                placeholder="Masukkan uraian UP..."
                                required>{{ old('uraian') }}</textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="ppd-up-rekening-asal" class="form-label">Rekening Asal</label>
                                <select id="ppd-up-rekening-asal" name="rekening_asal" class="form-select" required>
                                    <option value="">Pilih rekening asal...</option>
                                    @foreach ($rekeningAsalOptions as $opt)
                                        <option value="{{ $opt['value'] }}" @selected(old('rekening_asal') === $opt['value'])>
                                            {{ $opt['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="ppd-up-rekening-tujuan" class="form-label">Rekening Tujuan</label>
                                <select id="ppd-up-rekening-tujuan" name="rekening_tujuan" class="form-select" required>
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
                                <label for="ppd-up-jumlah" class="form-label">Jumlah UP</label>
                                <input type="text"
                                    id="ppd-up-jumlah"
                                    name="jumlah"
                                    class="form-control"
                                    inputmode="decimal"
                                    value="{{ old('jumlah', $defaultJumlahUp) }}"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label for="ppd-up-tanggal-sppd" class="form-label">Tanggal SPPD</label>
                                <input type="date"
                                    id="ppd-up-tanggal-sppd"
                                    name="tanggal_sppd"
                                    class="form-control"
                                    min="{{ $tahunAktif }}-01-01"
                                    max="{{ $tahunAktif }}-12-31"
                                    value="{{ old('tanggal_sppd', $defaultTanggalSppd) }}"
                                    required>
                            </div>
                        </div>

                        <div class="mb-1">
                            <label for="ppd-up-keterangan" class="form-label">Keterangan</label>
                            <textarea id="ppd-up-keterangan"
                                name="keterangan"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                placeholder="Keterangan tambahan (opsional)...">{{ old('keterangan') }}</textarea>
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

    {{-- ==================== MODAL PROSES / EDIT OPD-UP ==================== --}}
    <div class="modal fade" id="modalOpdUp" tabindex="-1" aria-labelledby="modalOpdUpTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="opd-up-form" action="{{ route('opd-up.store') }}" method="POST" data-store-url="{{ route('opd-up.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="opd-up-method" value="POST">
                    <input type="hidden" name="ppd_up_id" id="opd-up-ppd-id" value="">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-info-subtle text-info" style="width: 34px; height: 34px;">
                                <i class="ri-file-check-line fs-5"></i>
                            </span>
                            <div>
                                <h5 class="modal-title mb-0" id="modalOpdUpTitle">Proses Otorisasi (OPD-UP)</h5>
                                <small class="text-muted">{{ Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="border rounded bg-light-subtle p-3 mb-3 small">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <span>SPPD: <code id="opd-summary-sppd">-</code></span>
                                <span class="fw-bold text-primary fs-6" id="opd-summary-jumlah">Rp 0</span>
                            </div>
                            <div class="text-body-secondary mb-1" id="opd-summary-uraian">-</div>
                            <div class="text-muted" id="opd-summary-rekening">-</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label for="opd-up-nomor" class="form-label">No OPD-UP</label>
                                <input type="text" id="opd-up-nomor" name="nomor" class="form-control" maxlength="100" placeholder="Nomor otomatis saat disimpan...">
                            </div>
                            <div class="col-md-5">
                                <label for="opd-up-tanggal" class="form-label">Tanggal OPD</label>
                                <input type="date" id="opd-up-tanggal" name="tanggal_opd" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31" value="{{ $defaultTanggalSppd }}" required>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="opd-up-dba" class="form-label">No DBA (opsional)</label>
                                <input type="text" id="opd-up-dba" name="no_dba" class="form-control" maxlength="100" placeholder="Masukkan nomor DBA bila ada...">
                            </div>
                            <div class="col-md-5">
                                <label for="opd-up-tanggal-dba" class="form-label">Tanggal DBA (opsional)</label>
                                <input type="date" id="opd-up-tanggal-dba" name="tanggal_dba" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31">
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

    {{-- ==================== MODAL PROSES / EDIT SPD-UP ==================== --}}
    <div class="modal fade" id="modalSpdUp" tabindex="-1" aria-labelledby="modalSpdUpTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="spd-up-form" action="{{ route('spd-up.store') }}" method="POST" data-store-url="{{ route('spd-up.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="spd-up-method" value="POST">
                    <input type="hidden" name="opd_up_id" id="spd-up-opd-id" value="">

                    <div class="modal-header border-bottom-0 pb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning" style="width: 34px; height: 34px;">
                                <i class="ri-file-download-line fs-5"></i>
                            </span>
                            <div>
                                <h5 class="modal-title mb-0" id="modalSpdUpTitle">Proses Pencairan (SPD-UP)</h5>
                                <small class="text-muted">{{ Auth::user()->upt }} - Tahun {{ $tahunAktif }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="border rounded bg-light-subtle p-3 mb-3 small">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <span>No OPD: <code id="spd-summary-opd">-</code></span>
                                <span class="fw-bold text-primary fs-6" id="spd-summary-jumlah">Rp 0</span>
                            </div>
                            <div class="text-body-secondary mb-1" id="spd-summary-uraian">-</div>
                            <div class="text-muted" id="spd-summary-rekening">-</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="spd-up-nomor" class="form-label">No SPD-UP</label>
                                <input type="text" id="spd-up-nomor" name="nomor" class="form-control" maxlength="100" placeholder="Nomor otomatis saat disimpan...">
                            </div>
                            <div class="col-md-5">
                                <label for="spd-up-tanggal" class="form-label">Tanggal SPD</label>
                                <input type="date" id="spd-up-tanggal" name="tanggal_spd" class="form-control" min="{{ $tahunAktif }}-01-01" max="{{ $tahunAktif }}-12-31" value="{{ $defaultTanggalSppd }}" required>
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

            const modalEl = document.getElementById('modalPpdUp');
            const modalTitle = document.getElementById('modalPpdUpTitle');
            const form = document.getElementById('ppd-up-form');
            const methodInput = document.getElementById('ppd-up-method');
            const formActionHidden = document.getElementById('ppd-up-form-action');
            const formMethodHidden = document.getElementById('ppd-up-form-method');
            const editingIdInput = document.getElementById('ppd-up-editing-id');

            const nomorInput = document.getElementById('ppd-up-nomor');
            const uraianInput = document.getElementById('ppd-up-uraian');
            const rekAsalSelect = document.getElementById('ppd-up-rekening-asal');
            const rekTujuanSelect = document.getElementById('ppd-up-rekening-tujuan');
            const jumlahInput = document.getElementById('ppd-up-jumlah');
            const tanggalSppdInput = document.getElementById('ppd-up-tanggal-sppd');
            const keteranganInput = document.getElementById('ppd-up-keterangan');

            const DEFAULT_TANGGAL = @json($defaultTanggalSppd);
            const DEFAULT_JUMLAH = @json($defaultJumlahUp);

            function formatRupiahDigits(value) {
                const text = String(value ?? '').trim();
                if (text === '') return '';
                const clean = text.replace(/\./g, '').replace(/[^0-9]/g, '').replace(/^0+(?=\d)/, '');
                return clean === '' ? '0' : clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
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
                    modalTitle.textContent = 'Edit Uang Persediaan (UP)';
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
                    modalTitle.textContent = 'Tambah Uang Persediaan (UP)';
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

                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            jumlahInput?.addEventListener('input', function () {
                this.value = formatRupiahDigits(this.value);
            });

            document.getElementById('btnTambahPpdUp')?.addEventListener('click', () => openModal(null));
            document.querySelectorAll('.edit-ppd-up-btn').forEach((btn) => {
                btn.addEventListener('click', () => openModal(JSON.parse(btn.dataset.record)));
            });

            if (modalEl?.dataset?.openOnLoad === '1') {
                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(modalEl).show();
            }

            // ========== OPD-UP Modal ==========
            const opdModalEl = document.getElementById('modalOpdUp');
            const opdForm = document.getElementById('opd-up-form');
            const opdTitle = document.getElementById('modalOpdUpTitle');
            const opdMethod = document.getElementById('opd-up-method');
            const opdPpdId = document.getElementById('opd-up-ppd-id');
            const opdNomor = document.getElementById('opd-up-nomor');
            const opdTanggal = document.getElementById('opd-up-tanggal');
            const opdDba = document.getElementById('opd-up-dba');
            const opdTanggalDba = document.getElementById('opd-up-tanggal-dba');

            function openOpdModal(record, isEdit = false) {
                if (!opdModalEl) return;
                document.getElementById('opd-summary-sppd').textContent = record.nomor || '-';
                document.getElementById('opd-summary-jumlah').textContent = 'Rp ' + formatRupiahDigits(record.jumlah || '0');
                document.getElementById('opd-summary-uraian').textContent = record.uraian || '-';
                document.getElementById('opd-summary-rekening').textContent =
                    (record.rekening_asal_label || '-') + ' → ' + (record.rekening_tujuan_label || '-');

                if (isEdit) {
                    opdTitle.textContent = 'Edit Otorisasi (OPD-UP)';
                    opdForm.action = record.update_url;
                    opdMethod.value = 'PUT';
                    opdPpdId.value = String(record.id || '');
                    opdNomor.value = record.no_opd || '';
                    opdTanggal.value = record.tanggal_opd || DEFAULT_TANGGAL;
                    opdDba.value = record.no_dba || '';
                    opdTanggalDba.value = record.tanggal_dba || '';
                } else {
                    opdTitle.textContent = 'Proses Otorisasi (OPD-UP)';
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

            document.querySelectorAll('.proses-opd-btn').forEach((btn) => {
                btn.addEventListener('click', () => openOpdModal(JSON.parse(btn.dataset.record), false));
            });
            document.querySelectorAll('.edit-opd-up-btn').forEach((btn) => {
                btn.addEventListener('click', () => openOpdModal(JSON.parse(btn.dataset.record), true));
            });

            // ========== SPD-UP Modal ==========
            const spdModalEl = document.getElementById('modalSpdUp');
            const spdForm = document.getElementById('spd-up-form');
            const spdTitle = document.getElementById('modalSpdUpTitle');
            const spdMethod = document.getElementById('spd-up-method');
            const spdOpdId = document.getElementById('spd-up-opd-id');
            const spdNomor = document.getElementById('spd-up-nomor');
            const spdTanggal = document.getElementById('spd-up-tanggal');

            function openSpdModal(record, isEdit = false) {
                if (!spdModalEl) return;
                document.getElementById('spd-summary-opd').textContent = record.no_opd || '-';
                document.getElementById('spd-summary-jumlah').textContent = 'Rp ' + formatRupiahDigits(record.jumlah || '0');
                document.getElementById('spd-summary-uraian').textContent = record.uraian || '-';
                document.getElementById('spd-summary-rekening').textContent =
                    (record.rekening_asal_label || '-') + ' → ' + (record.rekening_tujuan_label || '-');

                if (isEdit) {
                    spdTitle.textContent = 'Edit Pencairan (SPD-UP)';
                    spdForm.action = record.update_url;
                    spdMethod.value = 'PUT';
                    spdOpdId.value = String(record.id || '');
                    spdNomor.value = record.no_spd || '';
                    spdTanggal.value = record.tanggal_spd || DEFAULT_TANGGAL;
                } else {
                    spdTitle.textContent = 'Proses Pencairan (SPD-UP)';
                    spdForm.action = spdForm.dataset.storeUrl;
                    spdMethod.value = 'POST';
                    spdOpdId.value = String(record.id || '');
                    spdNomor.value = '';
                    spdTanggal.value = DEFAULT_TANGGAL;
                }

                (window.bootstrap || bootstrap).Modal.getOrCreateInstance(spdModalEl).show();
            }

            document.querySelectorAll('.proses-spd-btn').forEach((btn) => {
                btn.addEventListener('click', () => openSpdModal(JSON.parse(btn.dataset.record), false));
            });
            document.querySelectorAll('.edit-spd-up-btn').forEach((btn) => {
                btn.addEventListener('click', () => openSpdModal(JSON.parse(btn.dataset.record), true));
            });
        }());
    </script>
@endsection
