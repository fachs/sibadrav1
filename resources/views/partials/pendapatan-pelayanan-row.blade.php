@php
    $currentUpt = $currentUpt ?? ($pendapatan?->nama_blud ?? old('nama_blud', request('puskesmas') ?: (auth()->user()->upt ?? '')));
    $unitPelayananList = \App\Models\JenisPelayananPendapatan::unitsFor($currentUpt);
    $selectedUnit = $row['unit_pelayanan'] ?? '';
    $isRsudUpt = \App\Support\ReferensiPendapatanRsud::isRsud($currentUpt);
    $rowUraian = $row['uraian'] ?? '';
    $rsudMatch = $isRsudUpt && $rowUraian !== ''
        ? app(\App\Support\ReferensiPendapatanRsud::class)->find($selectedUnit, $rowUraian)
        : null;
    $daftarPilihan = collect($rekeningTerpilih['pelayanan'] ?? [])->pluck('uraian')->all();
    $isKnownUraian = $rsudMatch !== null || ($rowUraian !== '' && in_array($rowUraian, $daftarPilihan, true));
    $manualValue = old('jenis_pelayanan.'.$index.'.uraian_manual', ($rowUraian !== '' && !$isKnownUraian) ? $rowUraian : '');
    $isManualUraian = trim((string) $manualValue) !== '';
    $selectDisabled = $isRsudUpt ? ($selectedUnit === '') : !$rekeningTerpilih;
@endphp
<div class="card border pelayanan-row" data-index="{{ $index }}">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Jenis Pelayanan <span class="pelayanan-number"></span></h6>
            <button type="button" class="btn btn-sm btn-outline-danger remove-pelayanan">Hapus Pelayanan</button>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-4 mb-3">
            <div class="form-check mb-0">
                <input type="hidden" name="jenis_pelayanan[{{ $index }}][gunakan_cagr]" value="0">
                <input id="cagr-{{ $index }}" name="jenis_pelayanan[{{ $index }}][gunakan_cagr]" type="checkbox" class="form-check-input cagr-toggle" value="1" @checked($row['gunakan_cagr'] ?? false) aria-controls="cagr-panel-{{ $index }}">
                <label for="cagr-{{ $index }}" class="form-check-label">Hitung Proyeksi CAGR</label>
            </div>
            <div class="form-check form-switch mb-0">
                <input id="manual-toggle-{{ $index }}" type="checkbox" role="switch" class="form-check-input manual-uraian-toggle" @checked($isManualUraian) aria-expanded="{{ $isManualUraian ? 'true' : 'false' }}" aria-controls="uraian-select-wrap-{{ $index }} uraian-manual-wrap-{{ $index }}">
                <label for="manual-toggle-{{ $index }}" class="form-check-label">Input Uraian Manual</label>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-5">
                <label for="unit-{{ $index }}" class="form-label">Unit Pelayanan</label>
                <select id="unit-{{ $index }}" name="jenis_pelayanan[{{ $index }}][unit_pelayanan]" class="form-select unit-pelayanan-select" required>
                    <option value="">Pilih Unit Pelayanan</option>
                    @foreach($unitPelayananList as $unitPelayanan)
                        <option value="{{ $unitPelayanan }}" @selected($selectedUnit === $unitPelayanan)>{{ $unitPelayanan }}</option>
                    @endforeach
                    @if($selectedUnit && !in_array($selectedUnit, $unitPelayananList, true))
                        <option value="{{ $selectedUnit }}" selected>{{ $selectedUnit }}</option>
                    @endif
                </select>
            </div>
            <div id="uraian-select-wrap-{{ $index }}" class="col-md-7 uraian-select-wrap" @if($isManualUraian) hidden @endif>
                <label for="uraian-{{ $index }}" class="form-label">Uraian Jenis Pelayanan (opsional)</label>
                <select id="uraian-{{ $index }}" name="jenis_pelayanan[{{ $index }}][uraian]" class="form-select pelayanan-select" @disabled($selectDisabled || $isManualUraian)>
                    <option value="">{{ $isRsudUpt ? ($selectedUnit !== '' ? 'Pilih Jenis Pelayanan' : 'Pilih Unit Pelayanan terlebih dahulu') : ($rekeningTerpilih ? 'Pilih Jenis Pelayanan' : 'Pilih kode rekening terlebih dahulu') }}</option>
                    @if($rsudMatch && !$isManualUraian)
                        <option value="{{ $rsudMatch['uraian'] }}" selected>{{ $rsudMatch['uraian'] }} — Rp {{ number_format((float) $rsudMatch['harga_satuan'], 0, ',', '.') }}</option>
                    @else
                        @foreach($rekeningTerpilih['pelayanan'] ?? [] as $pilihan)
                            <option value="{{ $pilihan['uraian'] }}" @selected(!$isManualUraian && $rowUraian === $pilihan['uraian'])>{{ $pilihan['uraian'] }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div id="uraian-manual-wrap-{{ $index }}" class="col-md-7 uraian-manual-wrap" @if(!$isManualUraian) hidden @endif>
                <label for="uraian-manual-{{ $index }}" class="form-label">Uraian Manual (opsional)</label>
                <input id="uraian-manual-{{ $index }}" name="jenis_pelayanan[{{ $index }}][uraian_manual]" type="text" maxlength="255" class="form-control pelayanan-manual-input" placeholder="Ketik uraian jenis pelayanan secara manual" value="{{ $manualValue }}" @disabled(!$isManualUraian)>
            </div>
            <div class="col-12 rsud-filter-panel" @if(!$isRsudUpt || $isManualUraian) hidden @endif>
                <div class="bg-light-subtle border rounded p-2">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label for="rsud-kategori-{{ $index }}" class="form-label small mb-1">Kategori Layanan (RSUD)</label>
                            <select id="rsud-kategori-{{ $index }}" class="form-select form-select-sm rsud-kategori-select">
                                <option value="">Semua Kategori</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="rsud-subkategori-{{ $index }}" class="form-label small mb-1">Sub Kategori / Kelompok</label>
                            <select id="rsud-subkategori-{{ $index }}" class="form-select form-select-sm rsud-subkategori-select">
                                <option value="">Semua Sub Kategori</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="rsud-search-{{ $index }}" class="form-label small mb-1">Cari Layanan / Tarif</label>
                            <input id="rsud-search-{{ $index }}" type="search" class="form-control form-control-sm rsud-search-input" placeholder="Ketik nama layanan atau tarif...">
                        </div>
                    </div>
                    <div class="form-text small rsud-match-info mt-1 mb-0"></div>
                </div>
            </div>
            @for($i = 1; $i <= 4; $i++)
                <div class="col-sm-6 col-lg-3 manual-field">
                    @php
                        $volRaw = (string) ($row['volume_'.$i] ?? 1);
                        $volClean = str_contains($volRaw, '.') ? rtrim(rtrim($volRaw, '0'), '.') : $volRaw;
                    @endphp
                    <label for="volume-{{ $index }}-{{ $i }}" class="form-label">Volume {{ $i }}</label>
                    <input id="volume-{{ $index }}-{{ $i }}" name="jenis_pelayanan[{{ $index }}][volume_{{ $i }}]" type="number" step="0.0001" min="0" max="99999999999.9999" class="form-control volume" required value="{{ $volClean }}">
                    <label for="satuan-{{ $index }}-{{ $i }}" class="form-label mt-2">Satuan {{ $i }}{{ $i > 1 ? ' (opsional)' : '' }}</label>
                    <input id="satuan-{{ $index }}-{{ $i }}" name="jenis_pelayanan[{{ $index }}][satuan_{{ $i }}]" class="form-control" maxlength="100" @required($i === 1) value="{{ $row['satuan_'.$i] ?? '' }}">
                </div>
            @endfor
            <div class="col-md-6 manual-field">
                <label for="harga-{{ $index }}" class="form-label">Harga Satuan (Rp)</label>
                <input id="harga-{{ $index }}" type="text" inputmode="decimal" class="form-control harga-view" required placeholder="Masukkan harga satuan">
                <input type="hidden" class="harga-value" name="jenis_pelayanan[{{ $index }}][harga_satuan]" value="{{ $row['harga_satuan'] ?? '' }}">
                
            </div>
            <div class="col-md-6">
                <label for="jumlah-{{ $index }}" class="form-label">Jumlah Pelayanan (Rp)</label>
                <input id="jumlah-{{ $index }}" class="form-control pelayanan-jumlah" readonly value="0">
            </div>
        </div>
        @php $tahunProyeksi = now()->year + 1; @endphp
        <div id="cagr-panel-{{ $index }}" class="cagr-panel bg-primary-subtle border rounded p-3 mt-3" hidden>
            <h6 class="mb-3">Proyeksi Metode CAGR — Tahun Anggaran {{ $tahunProyeksi }}</h6>
            <div class="row g-3">
                @foreach(['realisasi_tahun_3' => 'Realisasi Tahun −3 ('.($tahunProyeksi - 3).')', 'realisasi_tahun_2' => 'Realisasi Tahun −2 ('.($tahunProyeksi - 2).') — opsional', 'realisasi_jan_jun' => 'Realisasi Jan–Jun Tahun −1 ('.($tahunProyeksi - 1).')'] as $field => $label)
                    <div class="col-md-4">
                        <label for="{{ $field }}-{{ $index }}" class="form-label">{{ $label }}</label>
                        <input id="{{ $field }}-{{ $index }}" type="text" inputmode="decimal" class="form-control cagr-view" data-field="{{ $field }}" placeholder="0">
                        <input type="hidden" class="cagr-value" name="jenis_pelayanan[{{ $index }}][{{ $field }}]" data-field="{{ $field }}" value="{{ $row[$field] ?? '' }}">
                    </div>
                @endforeach
                <div class="col-md-4">
                    <label for="prognosis-{{ $index }}" class="form-label">Prognosis Tahun −1 (Jan–Jun × 2)</label>
                    <input id="prognosis-{{ $index }}" class="form-control cagr-prognosis" readonly>
                </div>
                <div class="col-md-4">
                    <label for="persen-{{ $index }}" class="form-label">CAGR (%)</label>
                    <input id="persen-{{ $index }}" class="form-control cagr-persen" readonly>
                </div>
                <div class="col-md-4">
                    <label for="proyeksi-{{ $index }}" class="form-label">Proyeksi Volume {{ $tahunProyeksi }}</label>
                    <input id="proyeksi-{{ $index }}" class="form-control cagr-proyeksi" readonly>
                    <button type="button" class="btn btn-primary btn-sm mt-2 use-cagr-volume" disabled>Gunakan sebagai Vol 1</button>
                </div>
            </div>
            <p class="small mt-3 mb-0">CAGR = (Prognosis tahun −1 ÷ Realisasi tahun −3)^(1/2) − 1. Proyeksi = Prognosis × (1 + CAGR), dibulatkan ke rupiah terdekat. Realisasi tahun −2 sebagai pembanding.</p>
            <p class="small mt-2 mb-0 cagr-status" role="status">Klik Gunakan sebagai Vol 1 untuk menyalin proyeksi ke Volume 1. Harga satuan, volume lain, dan satuan tetap mengikuti isian manual.</p>
        </div>
    </div>
</div>
