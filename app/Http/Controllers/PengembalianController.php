<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Penerimaan;
use App\Models\Pengembalian;
use App\Models\RekeningBlud;
use App\Models\UnitBlud;
use App\Support\ReferensiPendapatan;
use App\Support\TahunAnggaran;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengembalianController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureSchema();

        $selectedPeriode = $request->get('periode');
        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $tahun = TahunAnggaran::selected();
        $selectedUnitBludId = $isDinkes ? $request->get('unit_blud_id') : null;
        $unitBluds = $isDinkes ? UnitBlud::orderBy('nama')->get() : collect();
        $unitBlud = null;

        if ($isDinkes && filled($selectedUnitBludId)) {
            $selectedUnitBludId = $unitBluds->firstWhere('id', (int) $selectedUnitBludId)?->id;
        }

        $query = Pengembalian::with(['penerimaan.transaksis', 'rekeningBlud', 'rincians', 'unitBlud'])
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_anggaran', (string) $tahun)
                    ->orWhere(function ($q2) use ($tahun) {
                        $q2->whereNull('tahun_anggaran')
                            ->whereHas('penerimaan', fn ($pq) => $pq->where('tahun_anggaran', $tahun));
                    });
            });

        $penerimaanOptionsQuery = Penerimaan::with(['transaksis'])
            ->withSum('transaksis', 'total_biaya')
            ->where('tahun_anggaran', $tahun);

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud) {
                $query->whereRaw('1 = 0');
                $penerimaanOptionsQuery->whereRaw('1 = 0');
            } else {
                $query->where('unit_blud_id', $unitBlud->id);
                $penerimaanOptionsQuery->where('unit_blud_id', $unitBlud->id);
            }
        } elseif ($selectedUnitBludId) {
            $query->where('unit_blud_id', $selectedUnitBludId);
            $penerimaanOptionsQuery->where('unit_blud_id', $selectedUnitBludId);
        }

        if ($selectedPeriode) {
            $bulanAngka = $this->bulanToNumber($selectedPeriode);
            $query->where(function ($q) use ($selectedPeriode, $bulanAngka) {
                if ($bulanAngka !== null) {
                    $q->whereMonth('tanggal', $bulanAngka);
                }
                $q->orWhereHas('penerimaan', fn ($pq) => $pq->where('periode', $selectedPeriode));
            });

            $penerimaanOptionsQuery->where('periode', $selectedPeriode);
        }

        $pengembalians = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $penerimaanCandidates = $penerimaanOptionsQuery
            ->orderByDesc('tanggal_terima')
            ->orderByDesc('id')
            ->get();

        $usedByPenerimaan = $this->usedAmountsByPenerimaan($tahun, $unitBlud?->id ?? $selectedUnitBludId);
        $penerimaanOptions = $penerimaanCandidates->map(function (Penerimaan $p) use ($usedByPenerimaan) {
            $total = (float) ($p->transaksis_sum_total_biaya ?? $p->jumlah ?? 0);
            $used = (float) ($usedByPenerimaan[$p->id] ?? 0);
            $sisa = max(0.0, $total - $used);
            $nomorTbp = $p->nomor_tbp ?: ($p->nomor_terima ?: '-');

            return [
                'id' => $p->id,
                'unit_blud_id' => $p->unit_blud_id,
                'kode_rekening' => $p->kode_rekening,
                'uraian' => $p->uraian,
                'nomor_tbp' => $nomorTbp,
                'tanggal_terima' => $p->tanggal_terima ? Carbon::parse($p->tanggal_terima)->format('Y-m-d') : null,
                'total' => $total,
                'used' => $used,
                'sisa' => $sisa,
                'label' => sprintf(
                    'TBP: %s — %s (Total: Rp %s | Sisa: Rp %s)',
                    $nomorTbp,
                    $p->kode_rekening,
                    number_format($total, 0, ',', '.'),
                    number_format($sisa, 0, ',', '.')
                ),
            ];
        })->values();

        $rekeningOptions = $this->buildRekeningOptions($unitBlud?->id ?? $selectedUnitBludId, $isDinkes);
        $kodeRekeningOptions = app(ReferensiPendapatan::class)->pendapatanRekening();
        $defaultTanggal = $this->defaultTanggal($tahun);
        $targetUnit = $unitBlud ?? ($selectedUnitBludId ? $unitBluds->firstWhere('id', $selectedUnitBludId) : null);
        $defaultNomor = $this->suggestNomor($targetUnit, $defaultTanggal, $tahun);
        $nomorMeta = [
            'seq' => $this->nextSequence($targetUnit?->id, $tahun),
            'unit_code' => $this->unitCodeSegment($targetUnit),
            'tahun' => $tahun,
        ];

        return view('pengembalian', compact(
            'pengembalians',
            'selectedPeriode',
            'selectedUnitBludId',
            'unitBluds',
            'isDinkes',
            'penerimaanOptions',
            'rekeningOptions',
            'kodeRekeningOptions',
            'defaultTanggal',
            'defaultNomor',
            'nomorMeta',
            'tahun'
        ));
    }

    public function store(Request $request)
    {
        $this->ensureSchema();

        return $this->persist($request, null);
    }

    public function update(Request $request, $id)
    {
        $this->ensureSchema();
        $pengembalian = Pengembalian::with('rincians')->findOrFail($id);

        return $this->persist($request, $pengembalian);
    }

    private function persist(Request $request, ?Pengembalian $pengembalian)
    {
        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $tahun = TahunAnggaran::selected();

        $rawRincian = $request->input('rincian', []);
        if (is_array($rawRincian)) {
            $normalizedRincian = [];
            foreach ($rawRincian as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $row['jumlah'] = $this->normalizeMoney($row['jumlah'] ?? null);
                $normalizedRincian[] = $row;
            }
            $request->merge(['rincian' => $normalizedRincian]);
        }

        $allowedCodes = array_column(app(ReferensiPendapatan::class)->pendapatanRekening(), 'kode_rek');
        if ($pengembalian) {
            foreach ($pengembalian->rincians as $existingRow) {
                if (filled($existingRow->kode_rekening) && !in_array($existingRow->kode_rekening, $allowedCodes, true)) {
                    $allowedCodes[] = $existingRow->kode_rekening;
                }
            }
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date', ...TahunAnggaran::dateRules($tahun)],
            'nomor' => [
                'required',
                'string',
                'max:100',
                Rule::unique('pengembalians', 'nomor')
                    ->ignore($pengembalian?->id)
                    ->whereNull('deleted_at'),
            ],
            'penerimaan_id' => ['nullable', 'integer', Rule::exists('penerimaans', 'id')->whereNull('deleted_at')],
            'dibayar_dari' => ['required', 'string', 'max:100'],
            'pihak_ketiga' => ['required', 'string', 'max:255'],
            'rekening_penerima' => ['nullable', 'string', 'max:255'],
            'alasan' => ['required', 'string', 'max:1000'],
            'unit_blud_id' => ['nullable', 'integer', Rule::exists('unit_bluds', 'id')],
            'rincian' => ['required', 'array', 'min:1', 'max:50'],
            'rincian.*.kode_rekening' => ['required', 'string', 'max:100', Rule::in($allowedCodes)],
            'rincian.*.uraian' => ['nullable', 'string', 'max:255'],
            'rincian.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
        ], [
            'tanggal.required' => 'Tanggal pengembalian wajib diisi.',
            'nomor.required' => 'Nomor pengembalian wajib diisi.',
            'nomor.unique' => 'Nomor pengembalian tersebut sudah digunakan.',
            'dibayar_dari.required' => 'Rekening pembayaran wajib dipilih.',
            'pihak_ketiga.required' => 'Kolom Dikembalikan Kepada wajib diisi.',
            'alasan.required' => 'Alasan pengembalian wajib diisi.',
            'rincian.required' => 'Minimal isi 1 rincian kode rekening pendapatan.',
            'rincian.*.kode_rekening.required' => 'Kode rekening pada rincian wajib dipilih.',
            'rincian.*.kode_rekening.in' => 'Pilih kode rekening sesuai daftar referensi pendapatan.',
            'rincian.*.jumlah.required' => 'Jumlah pada rincian wajib diisi.',
            'rincian.*.jumlah.gt' => 'Jumlah pada rincian harus lebih besar dari 0.',
        ]);

        // Resolve Unit BLUD
        $unitBlud = null;
        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
            if (!$unitBlud) {
                return back()->withErrors(['unit_blud' => 'Unit BLUD tidak ditemukan berdasarkan UPT Anda.'])->withInput();
            }
            if ($pengembalian && (int) $pengembalian->unit_blud_id !== (int) $unitBlud->id) {
                return back()->withErrors(['pengembalian' => 'Data pengembalian tidak sesuai unit BLUD Anda.'])->withInput();
            }
            $unitBludId = (int) $unitBlud->id;
        } else {
            $unitBludId = (int) ($validated['unit_blud_id'] ?? $pengembalian?->unit_blud_id ?? 0);
        }

        // Resolve Bukti Penerimaan Asal (opsional)
        $penerimaan = null;
        if (!empty($validated['penerimaan_id'])) {
            $penerimaan = Penerimaan::withSum('transaksis', 'total_biaya')
                ->where('id', $validated['penerimaan_id'])
                ->where('tahun_anggaran', $tahun)
                ->first();

            if (!$penerimaan) {
                throw ValidationException::withMessages([
                    'penerimaan_id' => 'Bukti penerimaan asal tidak ditemukan pada tahun anggaran aktif.',
                ]);
            }

            if ($unitBludId > 0 && (int) $penerimaan->unit_blud_id !== $unitBludId) {
                throw ValidationException::withMessages([
                    'penerimaan_id' => 'Bukti penerimaan asal tidak sesuai dengan unit BLUD terpilih.',
                ]);
            }

            if ($unitBludId === 0) {
                $unitBludId = (int) $penerimaan->unit_blud_id;
            }
        }

        // Resolve Dibayar dari Rekening
        [$rekeningBludId, $dibayarDariLabel, $rekeningUnitId] = $this->resolveDibayarDari(
            $validated['dibayar_dari'],
            $unitBludId > 0 ? $unitBludId : null,
            $isDinkes
        );
        if ($unitBludId === 0 && $rekeningUnitId !== null) {
            $unitBludId = $rekeningUnitId;
        }

        if ($unitBludId === 0) {
            throw ValidationException::withMessages([
                'unit_blud_id' => 'Pilih Unit BLUD atau Bukti Penerimaan Asal / Rekening BLUD terlebih dahulu.',
            ]);
        }

        // Hitung total diminta & per kode rekening
        $totalDiminta = 0.0;
        $requestedByCode = [];
        $rincianRows = [];
        $refMap = collect(app(ReferensiPendapatan::class)->pendapatanRekening())->pluck('uraian', 'kode_rek');

        foreach ($validated['rincian'] as $row) {
            $kode = trim((string) $row['kode_rekening']);
            $jumlah = round((float) $row['jumlah'], 2);
            $uraian = trim((string) ($row['uraian'] ?? ''));

            $totalDiminta += $jumlah;
            $requestedByCode[$kode] = ($requestedByCode[$kode] ?? 0.0) + $jumlah;
            $rincianRows[] = [
                'kode_rekening' => $kode,
                'uraian' => $uraian !== '' ? $uraian : ($refMap[$kode] ?? null),
                'jumlah' => $jumlah,
            ];
        }

        // Validasi sisa bukti penerimaan asal bila dipilih
        if ($penerimaan) {
            $buktiTotal = (float) ($penerimaan->transaksis_sum_total_biaya ?? $penerimaan->jumlah ?? 0);
            $usedMap = $this->usedAmountsByPenerimaan($tahun, $unitBludId, $pengembalian?->id);
            $sisaBukti = max(0.0, $buktiTotal - (float) ($usedMap[$penerimaan->id] ?? 0));

            if (round($totalDiminta - $sisaBukti, 2) > 0) {
                throw ValidationException::withMessages([
                    'penerimaan_id' => sprintf(
                        'Total pengembalian (Rp %s) melebihi sisa bukti penerimaan asal (Rp %s).',
                        number_format($totalDiminta, 0, ',', '.'),
                        number_format($sisaBukti, 0, ',', '.')
                    ),
                ]);
            }
        }

        // Validasi realisasi per kode rekening s.d. tanggal pengembalian
        $tanggalStr = Carbon::parse($validated['tanggal'])->toDateString();
        foreach ($requestedByCode as $kode => $diminta) {
            $realisasi = (float) DB::table('transaksi_penerimaans as t')
                ->join('penerimaans as p', 't.penerimaan_id', '=', 'p.id')
                ->whereNull('p.deleted_at')
                ->where('p.unit_blud_id', $unitBludId)
                ->where('p.tahun_anggaran', (string) $tahun)
                ->whereRaw('TRIM(p.kode_rekening) = ?', [$kode])
                ->whereRaw('COALESCE(t.tanggal, p.tanggal_terima) <= ?', [$tanggalStr])
                ->sum('t.total_biaya');

            $sudahDikembalikanRincian = (float) DB::table('pengembalian_rincians as pr')
                ->join('pengembalians as pg', 'pr.pengembalian_id', '=', 'pg.id')
                ->whereNull('pg.deleted_at')
                ->where('pg.unit_blud_id', $unitBludId)
                ->where('pg.tahun_anggaran', (string) $tahun)
                ->whereRaw('TRIM(pr.kode_rekening) = ?', [$kode])
                ->when($pengembalian !== null, fn ($q) => $q->where('pg.id', '<>', $pengembalian->id))
                ->sum('pr.jumlah');

            $legacyPengembalian = Pengembalian::with(['penerimaan.transaksis'])
                ->whereNull('deleted_at')
                ->where('unit_blud_id', $unitBludId)
                ->whereDoesntHave('rincians')
                ->whereHas('penerimaan', function ($pq) use ($tahun, $kode) {
                    $pq->where('tahun_anggaran', (string) $tahun)
                        ->whereRaw('TRIM(kode_rekening) = ?', [$kode]);
                })
                ->when($pengembalian !== null, fn ($q) => $q->where('id', '<>', $pengembalian->id))
                ->get()
                ->sum(fn ($pg) => (float) $pg->jumlah);

            $sisaRealisasi = max(0.0, $realisasi - $sudahDikembalikanRincian - $legacyPengembalian);
            if (round($diminta - $sisaRealisasi, 2) > 0) {
                throw ValidationException::withMessages([
                    'rincian' => sprintf(
                        'Jumlah pengembalian kode rekening %s (Rp %s) melebihi sisa realisasi pendapatannya s.d. %s (Rp %s).',
                        $kode,
                        number_format($diminta, 0, ',', '.'),
                        Carbon::parse($tanggalStr)->format('d/m/Y'),
                        number_format($sisaRealisasi, 0, ',', '.')
                    ),
                ]);
            }
        }

        $safeAkunId = Akun::whereKey($user->id)->exists() ? $user->id : Akun::query()->value('id');
        $payload = [
            'tahun_anggaran' => (string) $tahun,
            'tanggal' => $tanggalStr,
            'nomor' => trim((string) $validated['nomor']),
            'penerimaan_id' => $penerimaan?->id,
            'rekening_blud_id' => $rekeningBludId,
            'dibayar_dari_rekening' => $dibayarDariLabel,
            'pihak_ketiga' => trim((string) $validated['pihak_ketiga']),
            'rekening_penerima' => filled($validated['rekening_penerima'] ?? null) ? trim((string) $validated['rekening_penerima']) : null,
            'alasan' => trim((string) $validated['alasan']),
            'total_jumlah' => round($totalDiminta, 2),
            'unit_blud_id' => $unitBludId,
            'akun_id' => $safeAkunId,
            'jenis_bukti' => 'Pengembalian Pendapatan',
            'dasar_pembayaran' => $dibayarDariLabel,
            'peruntukan' => trim((string) $validated['alasan']),
            'no_reg_spm' => '',
            'penolakan' => '',
        ];

        DB::transaction(function () use ($pengembalian, $payload, $rincianRows) {
            if ($pengembalian) {
                $pengembalian->update($payload);
                $pengembalian->rincians()->delete();
                $target = $pengembalian;
            } else {
                $target = Pengembalian::create($payload);
            }

            foreach ($rincianRows as $row) {
                $target->rincians()->create($row);
            }
        });

        return redirect()->route('pengembalian.index')
            ->with('success', $pengembalian ? 'Pengembalian pendapatan berhasil diperbarui.' : 'Pengembalian pendapatan berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        $this->ensureSchema();
        $pengembalian = Pengembalian::with('penerimaan')->findOrFail($id);
        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
            abort_if(!$unitBlud || (int) $pengembalian->unit_blud_id !== (int) $unitBlud->id, 403, 'Data pengembalian tidak sesuai unit BLUD Anda.');
        }

        $periode = optional($pengembalian->penerimaan)->periode;
        $pengembalian->delete();

        return redirect()->route('pengembalian.index', ['periode' => $periode])
            ->with('success', 'Pengembalian berhasil dihapus.');
    }

    public function search(Request $request)
    {
        $search = $request->q;

        $data = Akun::where('nama', 'like', "%$search%")
            ->limit(20)
            ->get();

        return response()->json(
            $data->map(function ($item) {
                return [
                    'id' => $item->id,
                    'text' => $item->nama,
                ];
            })
        );
    }

    private function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        if (Schema::hasTable('pengembalians')) {
            Schema::table('pengembalians', function (Blueprint $table) {
                if (!Schema::hasColumn('pengembalians', 'tahun_anggaran')) {
                    $table->string('tahun_anggaran', 20)->nullable()->after('id');
                }
                if (!Schema::hasColumn('pengembalians', 'rekening_blud_id')) {
                    $table->unsignedBigInteger('rekening_blud_id')->nullable()->after('penerimaan_id');
                }
                if (!Schema::hasColumn('pengembalians', 'dibayar_dari_rekening')) {
                    $table->string('dibayar_dari_rekening', 150)->nullable()->after('rekening_blud_id');
                }
                if (!Schema::hasColumn('pengembalians', 'rekening_penerima')) {
                    $table->string('rekening_penerima', 255)->nullable()->after('pihak_ketiga');
                }
                if (!Schema::hasColumn('pengembalians', 'alasan')) {
                    $table->text('alasan')->nullable()->after('rekening_penerima');
                }
                if (!Schema::hasColumn('pengembalians', 'total_jumlah')) {
                    $table->decimal('total_jumlah', 18, 2)->default(0)->after('alasan');
                }
            });

            if (DB::getDriverName() === 'mysql') {
                foreach ([
                    'ALTER TABLE `pengembalians` MODIFY `penerimaan_id` BIGINT UNSIGNED NULL',
                    'ALTER TABLE `pengembalians` MODIFY `akun_id` BIGINT UNSIGNED NULL',
                    'ALTER TABLE `pengembalians` MODIFY `jenis_bukti` VARCHAR(255) NULL',
                    'ALTER TABLE `pengembalians` MODIFY `dasar_pembayaran` VARCHAR(255) NULL',
                    'ALTER TABLE `pengembalians` MODIFY `peruntukan` TEXT NULL',
                    'ALTER TABLE `pengembalians` MODIFY `no_reg_spm` VARCHAR(255) NULL',
                    'ALTER TABLE `pengembalians` MODIFY `penolakan` TEXT NULL',
                ] as $sql) {
                    try {
                        DB::statement($sql);
                    } catch (\Throwable $e) {
                        // Ignore when already nullable
                    }
                }
            } else {
                try {
                    Schema::table('pengembalians', function (Blueprint $table) {
                        $table->unsignedBigInteger('penerimaan_id')->nullable()->change();
                        $table->unsignedBigInteger('akun_id')->nullable()->change();
                    });
                } catch (\Throwable $e) {
                    // Ignore when already nullable
                }
            }
        }

        if (!Schema::hasTable('pengembalian_rincians')) {
            Schema::create('pengembalian_rincians', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pengembalian_id')->constrained('pengembalians')->cascadeOnUpdate()->cascadeOnDelete();
                $table->string('kode_rekening', 100);
                $table->string('uraian', 255)->nullable();
                $table->decimal('jumlah', 18, 2);
                $table->timestamps();
            });
        }
    }

    private function buildRekeningOptions(?int $unitBludId, bool $isDinkes): array
    {
        $options = [];
        if (Schema::hasTable('rekening_bluds')) {
            $query = RekeningBlud::with('unitBlud')->orderBy('unit_blud_id')->orderBy('id');
            if (!$isDinkes || $unitBludId) {
                $query->where('unit_blud_id', $unitBludId ?: 0);
            }
            foreach ($query->get() as $rek) {
                $unitPrefix = ($isDinkes && !$unitBludId && $rek->unitBlud) ? $rek->unitBlud->nama . ' — ' : '';
                $options[] = [
                    'value' => 'id:' . $rek->id,
                    'rekening_blud_id' => $rek->id,
                    'jenis' => $rek->jenis,
                    'unit_blud_id' => $rek->unit_blud_id,
                    'label' => $unitPrefix . $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                ];
            }
        }

        if (empty($options)) {
            foreach ([RekeningBlud::JENIS_PENERIMAAN, RekeningBlud::JENIS_BLUD] as $jenis) {
                $options[] = [
                    'value' => 'jenis:' . $jenis,
                    'rekening_blud_id' => null,
                    'jenis' => $jenis,
                    'unit_blud_id' => $unitBludId,
                    'label' => $jenis,
                ];
            }
        }

        return $options;
    }

    private function resolveDibayarDari(string $rawValue, ?int $unitBludId, bool $isDinkes): array
    {
        if (str_starts_with($rawValue, 'id:') && Schema::hasTable('rekening_bluds')) {
            $id = (int) substr($rawValue, 3);
            $rek = RekeningBlud::find($id);
            if (!$rek) {
                throw ValidationException::withMessages(['dibayar_dari' => 'Rekening pembayaran tidak ditemukan.']);
            }
            if ($unitBludId && (int) $rek->unit_blud_id !== $unitBludId) {
                throw ValidationException::withMessages(['dibayar_dari' => 'Rekening pembayaran tidak sesuai unit BLUD.']);
            }

            return [
                $rek->id,
                $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                (int) $rek->unit_blud_id,
            ];
        }

        if (str_starts_with($rawValue, 'jenis:')) {
            $jenis = trim(substr($rawValue, 6));
            if (!in_array($jenis, RekeningBlud::JENIS_LIST, true)) {
                throw ValidationException::withMessages(['dibayar_dari' => 'Jenis rekening pembayaran tidak valid.']);
            }

            return [null, $jenis, $unitBludId];
        }

        throw ValidationException::withMessages(['dibayar_dari' => 'Pilih rekening pembayaran yang valid.']);
    }

    private function usedAmountsByPenerimaan(int $tahun, ?int $unitBludId, ?int $ignorePengembalianId = null): array
    {
        $rows = Pengembalian::with(['rincians', 'penerimaan.transaksis'])
            ->whereNotNull('penerimaan_id')
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_anggaran', (string) $tahun)
                    ->orWhere(function ($q2) use ($tahun) {
                        $q2->whereNull('tahun_anggaran')
                            ->whereHas('penerimaan', fn ($pq) => $pq->where('tahun_anggaran', $tahun));
                    });
            })
            ->when($unitBludId !== null, fn ($q) => $q->where('unit_blud_id', $unitBludId))
            ->when($ignorePengembalianId !== null, fn ($q) => $q->where('id', '<>', $ignorePengembalianId))
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row->penerimaan_id;
            $map[$pid] = ($map[$pid] ?? 0.0) + (float) $row->jumlah;
        }

        return $map;
    }

    private function defaultTanggal(int $tahun): string
    {
        $today = Carbon::now('Asia/Jakarta');
        if ((int) $today->year === $tahun) {
            return $today->toDateString();
        }

        return sprintf('%04d-01-01', $tahun);
    }

    private function nextSequence(?int $unitBludId, int $tahun): int
    {
        $count = Pengembalian::withTrashed()
            ->when($unitBludId !== null, fn ($q) => $q->where('unit_blud_id', $unitBludId))
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_anggaran', (string) $tahun)
                    ->orWhereYear('tanggal', $tahun);
            })
            ->count();

        return $count + 1;
    }

    private function unitCodeSegment(?UnitBlud $unitBlud): string
    {
        if (!$unitBlud) {
            return '999900000000';
        }

        return '9999' . str_pad((string) $unitBlud->id, 8, '0', STR_PAD_LEFT);
    }

    private function suggestNomor(?UnitBlud $unitBlud, string $tanggal, int $tahun): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $month = Carbon::parse($tanggal)->month;

        return sprintf(
            '%04d/PP/%s/%s/%d',
            $this->nextSequence($unitBlud?->id, $tahun),
            $romans[$month] ?? 'I',
            $this->unitCodeSegment($unitBlud),
            $tahun
        );
    }

    private function normalizeMoney($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        $str = preg_replace('/\s+/', '', $str);

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $str)) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif (str_contains($str, ',') && !str_contains($str, '.')) {
            $str = str_replace(',', '.', $str);
        }

        return $str;
    }

    private function bulanToNumber(string $bulan): ?int
    {
        $map = [
            'Januari' => 1, 'Februari' => 2, 'Maret' => 3, 'April' => 4,
            'Mei' => 5, 'Juni' => 6, 'Juli' => 7, 'Agustus' => 8,
            'September' => 9, 'Oktober' => 10, 'November' => 11, 'Desember' => 12,
        ];

        return $map[$bulan] ?? null;
    }
}
