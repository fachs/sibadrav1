<?php

namespace App\Http\Controllers;

use App\Models\BkuBendaharaPengeluaran;
use App\Models\LpjPengeluaranUp;
use App\Models\LpjPengeluaranUpItem;
use App\Models\UnitBlud;
use App\Models\Up;
use App\Models\User;
use App\Support\RekeningBludOptions;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class LpjPengeluaranController extends Controller
{
    public const BULAN_LIST = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request)
    {
        self::ensureSchema();

        $user = auth()->user();
        $tahun = TahunAnggaran::selected($request);
        $canFilterUnit = $user->isDinasKesehatan() || $user->hasAnyRole(['Superuser', 'Perencanaan', 'Kepala Dinas', 'Sekretaris Dinas']);

        $unitOptions = $canFilterUnit ? UnitBlud::orderBy('nama')->get() : collect();
        if ($canFilterUnit) {
            $requestedUnitId = $request->input('unit_blud_id');
            $selectedUnit = $requestedUnitId
                ? UnitBlud::find($requestedUnitId)
                : $unitOptions->first();
        } else {
            $selectedUnit = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
        }

        $defaultBulan = (int) Carbon::now('Asia/Jakarta')->year === $tahun
            ? (int) Carbon::now('Asia/Jakarta')->month
            : 12;
        $selectedBulan = (int) $request->input('bulan', $defaultBulan);
        if ($selectedBulan < 1 || $selectedBulan > 12) {
            $selectedBulan = $defaultBulan;
        }

        $unitId = $selectedUnit?->id;

        $lpjList = $unitId
            ? LpjPengeluaranUp::where('tahun_anggaran', $tahun)
                ->where('unit_blud_id', $unitId)
                ->with(['items', 'disahkanOlehUser'])
                ->orderByDesc('bulan')
                ->orderByDesc('id')
                ->get()
            : collect();

        $sdBulanLalu = ['gaji' => 0, 'barang' => 0, 'up_gu' => 0, 'total' => 0];
        $bulanIni = ['gaji' => 0, 'barang' => 0, 'up_gu' => 0, 'total' => 0];

        if ($unitId) {
            foreach ($lpjList as $lpj) {
                if ((int) $lpj->bulan < $selectedBulan) {
                    $sdBulanLalu['up_gu'] += (int) $lpj->total_jumlah;
                } elseif ((int) $lpj->bulan === $selectedBulan) {
                    $bulanIni['up_gu'] += (int) $lpj->total_jumlah;
                }
            }

            if (Schema::hasTable('spd_lss') && Schema::hasTable('opd_lss') && Schema::hasTable('ppd_lss')) {
                $lsDateExpr = 'COALESCE(s.tanggal_dba, DATE(s.created_at))';
                $lsRows = DB::table('spd_lss as s')
                    ->leftJoin('opd_lss as o', function ($join) {
                        $join->on('o.id', '=', 's.opd_ls_id')
                            ->on('o.unit_blud_id', '=', 's.unit_blud_id')
                            ->whereNull('o.deleted_at');
                    })
                    ->leftJoin('ppd_lss as p', function ($join) {
                        $join->on('p.id', '=', 'o.ppd_ls_id')
                            ->on('p.unit_blud_id', '=', 's.unit_blud_id')
                            ->whereNull('p.deleted_at');
                    })
                    ->whereNull('s.deleted_at')
                    ->where('s.unit_blud_id', $unitId)
                    ->where('s.tahun_anggaran', (string) $tahun)
                    ->whereRaw($lsDateExpr . ' >= ? AND ' . $lsDateExpr . ' < ?', [$tahun . '-01-01', ($tahun + 1) . '-01-01'])
                    ->select(['s.jumlah_akhir', 'p.kode_rekening'])
                    ->selectRaw($lsDateExpr . ' AS tanggal')
                    ->get();

                foreach ($lsRows as $row) {
                    $month = (int) substr((string) $row->tanggal, 5, 2);
                    $key = str_starts_with((string) $row->kode_rekening, '5.1.01') ? 'gaji' : 'barang';
                    if ($month < $selectedBulan) {
                        $sdBulanLalu[$key] += (int) $row->jumlah_akhir;
                    } elseif ($month === $selectedBulan) {
                        $bulanIni[$key] += (int) $row->jumlah_akhir;
                    }
                }
            }
        }

        $sdBulanLalu['total'] = $sdBulanLalu['gaji'] + $sdBulanLalu['barang'] + $sdBulanLalu['up_gu'];
        $bulanIni['total'] = $bulanIni['gaji'] + $bulanIni['barang'] + $bulanIni['up_gu'];

        $totalUpDisahkan = $unitId
            ? (int) Up::where('tahun_anggaran', $tahun)
                ->where('unit_blud_id', $unitId)
                ->whereNotNull('no_spd')
                ->where('no_spd', '<>', '')
                ->get(['jumlah', 'potongan'])
                ->sum(fn ($up) => max(0, (int) $up->jumlah - (int) $up->potongan))
            : 0;

        $totalSudahLpj = (int) $lpjList->sum('total_jumlah');
        $realisasiPersen = $totalUpDisahkan > 0
            ? round(($totalSudahLpj / $totalUpDisahkan) * 100, 1)
            : 0.0;
        $memenuhiSyaratGu = $realisasiPersen >= 50.0;

        $usedBkuIds = $unitId
            ? LpjPengeluaranUpItem::whereHas('lpj', function ($q) use ($tahun, $unitId) {
                $q->where('tahun_anggaran', $tahun)
                    ->where('unit_blud_id', $unitId)
                    ->whereNull('deleted_at');
            })->pluck('bku_bendahara_pengeluaran_id')->all()
            : [];

        $kwitansiTersedia = $unitId
            ? TahunAnggaran::dates(BkuBendaharaPengeluaran::query(), 'tanggal', $tahun)
                ->where('unit_blud_id', $unitId)
                ->where('is_saldo_awal', false)
                ->whereNull('parent_bku_id')
                ->whereNull('spd_ls_id')
                ->where('pengeluaran', '>', 0)
                ->when(!empty($usedBkuIds), fn ($q) => $q->whereNotIn('id', $usedBkuIds))
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
            : collect();

        $defaultTanggalDibuat = (int) Carbon::now('Asia/Jakarta')->year === $tahun
            ? Carbon::now('Asia/Jakarta')->toDateString()
            : sprintf('%04d-%02d-01', $tahun, $selectedBulan);

        return view('lpj-pengeluaran', [
            'tahun' => $tahun,
            'bulanList' => self::BULAN_LIST,
            'selectedBulan' => $selectedBulan,
            'canFilterUnit' => $canFilterUnit,
            'unitOptions' => $unitOptions,
            'selectedUnit' => $selectedUnit,
            'sdBulanLalu' => $sdBulanLalu,
            'bulanIni' => $bulanIni,
            'totalUpDisahkan' => $totalUpDisahkan,
            'totalSudahLpj' => $totalSudahLpj,
            'realisasiPersen' => $realisasiPersen,
            'memenuhiSyaratGu' => $memenuhiSyaratGu,
            'lpjList' => $lpjList,
            'kwitansiTersedia' => $kwitansiTersedia,
            'defaultTanggalDibuat' => $defaultTanggalDibuat,
        ]);
    }

    public function store(Request $request)
    {
        return $this->persist($request);
    }

    public function update(Request $request, $id)
    {
        self::ensureSchema();

        $lpj = LpjPengeluaranUp::where('tahun_anggaran', TahunAnggaran::selected($request))->findOrFail($id);
        if ($lpj->status === 'disahkan') {
            return back()->withErrors(['LPJ yang sudah disahkan tidak dapat diubah.']);
        }

        return $this->persist($request, $lpj);
    }

    private function persist(Request $request, ?LpjPengeluaranUp $lpj = null)
    {
        self::ensureSchema();

        if (!auth()->user()->hasRole('Bendahara Pengeluaran')) {
            return back()->withErrors(['Akses ditolak: Hanya Bendahara Pengeluaran yang dapat mengelola LPJ UP/GU.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $user = auth()->user();
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        if (!$unitBlud) {
            return back()->withErrors(['Unit BLUD tidak ditemukan berdasarkan UPT user.'])->withInput();
        }

        if ($lpj && (int) $lpj->unit_blud_id !== (int) $unitBlud->id) {
            return back()->withErrors(['Data tidak sesuai Unit BLUD Anda.'])->withInput();
        }

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tanggal_dibuat' => TahunAnggaran::dateRules(),
            'uraian' => ['nullable', 'string', 'max:1000'],
            'bku_ids' => ['required', 'array', 'min:1'],
            'bku_ids.*' => ['integer'],
        ], [
            'bulan.required' => 'Bulan LPJ wajib dipilih.',
            'tanggal_dibuat.required' => 'Tanggal dibuat wajib diisi.',
            'bku_ids.required' => 'Pilih minimal 1 kwitansi BKU untuk di-LPJ-kan.',
            'bku_ids.min' => 'Pilih minimal 1 kwitansi BKU untuk di-LPJ-kan.',
        ]);

        $selectedIds = array_values(array_unique(array_map('intval', $validated['bku_ids'])));

        $usedIds = LpjPengeluaranUpItem::whereHas('lpj', function ($q) use ($tahun, $unitBlud, $lpj) {
            $q->where('tahun_anggaran', $tahun)
                ->where('unit_blud_id', $unitBlud->id)
                ->whereNull('deleted_at')
                ->when($lpj, fn ($qq) => $qq->where('id', '<>', $lpj->id));
        })->pluck('bku_bendahara_pengeluaran_id')->all();

        $bkuRows = TahunAnggaran::dates(BkuBendaharaPengeluaran::query(), 'tanggal', $tahun)
            ->where('unit_blud_id', $unitBlud->id)
            ->where('is_saldo_awal', false)
            ->whereNull('parent_bku_id')
            ->whereNull('spd_ls_id')
            ->where('pengeluaran', '>', 0)
            ->whereIn('id', $selectedIds)
            ->when(!empty($usedIds), fn ($q) => $q->whereNotIn('id', $usedIds))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        if ($bkuRows->count() !== count($selectedIds)) {
            return back()->withErrors(['Sebagian kwitansi yang dipilih tidak valid atau sudah masuk LPJ lain.'])->withInput();
        }

        $totalJumlah = (int) $bkuRows->sum('pengeluaran');
        $tanggalDibuat = Carbon::parse($validated['tanggal_dibuat'])->toDateString();

        DB::transaction(function () use ($lpj, $unitBlud, $tahun, $validated, $tanggalDibuat, $totalJumlah, $bkuRows, $user) {
            if ($lpj) {
                $lpj->update([
                    'bulan' => (int) $validated['bulan'],
                    'tanggal_dibuat' => $tanggalDibuat,
                    'uraian' => filled($validated['uraian'] ?? null) ? trim((string) $validated['uraian']) : null,
                    'total_jumlah' => $totalJumlah,
                ]);
                $lpj->items()->delete();
                $targetLpj = $lpj;
            } else {
                $targetLpj = LpjPengeluaranUp::create([
                    'unit_blud_id' => $unitBlud->id,
                    'tahun_anggaran' => $tahun,
                    'nomor' => $this->generateNomor($unitBlud->id, $tanggalDibuat, $tahun),
                    'bulan' => (int) $validated['bulan'],
                    'tanggal_dibuat' => $tanggalDibuat,
                    'uraian' => filled($validated['uraian'] ?? null) ? trim((string) $validated['uraian']) : null,
                    'total_jumlah' => $totalJumlah,
                    'status' => 'draft',
                    'created_by' => $user->id,
                ]);
            }

            foreach ($bkuRows as $row) {
                $targetLpj->items()->create([
                    'bku_bendahara_pengeluaran_id' => $row->id,
                    'no_transaksi' => $row->no_transaksi,
                    'tanggal' => $row->tanggal,
                    'kode_rekening' => $row->kode_rekening,
                    'uraian' => $row->uraian,
                    'jumlah' => (int) $row->pengeluaran,
                ]);
            }
        });

        return redirect()->route('lpj-pengeluaran.index', ['bulan' => (int) $validated['bulan']])
            ->with('success', $lpj ? 'LPJ Pengeluaran UP/GU berhasil diperbarui.' : 'LPJ Pengeluaran UP/GU berhasil ditambahkan.');
    }

    public function destroy(Request $request, $id)
    {
        self::ensureSchema();

        if (!auth()->user()->hasRole('Bendahara Pengeluaran')) {
            return back()->withErrors(['Akses ditolak: Hanya Bendahara Pengeluaran yang dapat menghapus LPJ UP/GU.']);
        }

        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) auth()->user()->upt))])->firstOrFail();
        $lpj = LpjPengeluaranUp::where('tahun_anggaran', TahunAnggaran::selected($request))
            ->where('unit_blud_id', $unitBlud->id)
            ->findOrFail($id);

        if ($lpj->status === 'disahkan') {
            return back()->withErrors(['LPJ yang sudah disahkan tidak dapat dihapus.']);
        }

        $lpj->items()->delete();
        $lpj->delete();

        return redirect()->route('lpj-pengeluaran.index')->with('success', 'LPJ Pengeluaran UP/GU berhasil dihapus.');
    }

    public function sahkan(Request $request, $id)
    {
        self::ensureSchema();

        if (!auth()->user()->hasAnyRole(['Kepala Puskesmas', 'Pejabat Keuangan'])) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas atau Pejabat Keuangan yang dapat mengesahkan LPJ UP/GU.']);
        }

        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) auth()->user()->upt))])->firstOrFail();
        $lpj = LpjPengeluaranUp::where('tahun_anggaran', TahunAnggaran::selected($request))
            ->where('unit_blud_id', $unitBlud->id)
            ->findOrFail($id);

        $lpj->update([
            'status' => 'disahkan',
            'disahkan_oleh' => auth()->id(),
            'disahkan_at' => now(),
        ]);

        return redirect()->route('lpj-pengeluaran.index', ['bulan' => $lpj->bulan])
            ->with('success', 'LPJ Pengeluaran UP/GU berhasil disahkan.');
    }

    public function batalSahkan(Request $request, $id)
    {
        self::ensureSchema();

        if (!auth()->user()->hasAnyRole(['Kepala Puskesmas', 'Pejabat Keuangan'])) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas atau Pejabat Keuangan yang dapat membatalkan pengesahan LPJ UP/GU.']);
        }

        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) auth()->user()->upt))])->firstOrFail();
        $lpj = LpjPengeluaranUp::where('tahun_anggaran', TahunAnggaran::selected($request))
            ->where('unit_blud_id', $unitBlud->id)
            ->findOrFail($id);

        $lpj->update([
            'status' => 'draft',
            'disahkan_oleh' => null,
            'disahkan_at' => null,
        ]);

        return redirect()->route('lpj-pengeluaran.index', ['bulan' => $lpj->bulan])
            ->with('success', 'Pengesahan LPJ Pengeluaran UP/GU dibatalkan.');
    }

    public function unduhPdf(Request $request, $id)
    {
        self::ensureSchema();

        $lpj = LpjPengeluaranUp::where('tahun_anggaran', TahunAnggaran::selected($request))
            ->with(['unitBlud', 'items'])
            ->findOrFail($id);

        $user = auth()->user();
        $canViewAll = $user->isDinasKesehatan() || $user->hasAnyRole(['Superuser', 'Perencanaan', 'Kepala Dinas', 'Sekretaris Dinas']);

        if (!$canViewAll) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
            if (!$unitBlud || (int) $lpj->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh LPJ ini.');
            }
        }

        $bendaharaUser = User::whereRaw('LOWER(upt) = ?', [strtolower(trim((string) ($lpj->unitBlud?->nama ?? '')))])
            ->withRole('Bendahara Pengeluaran')
            ->first();

        $pdf = Pdf::loadView('pdf.lpj-pengeluaran-up', [
            'lpj' => $lpj,
            'bulanNama' => self::BULAN_LIST[(int) $lpj->bulan] ?? '-',
            'bendaharaUser' => $bendaharaUser,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('LPJ-UPGU-' . str_replace('/', '-', $lpj->nomor) . '.pdf');
    }

    public static function ensureSchema(): void
    {
        if (!Schema::hasTable('lpj_pengeluaran_ups')) {
            Schema::create('lpj_pengeluaran_ups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unit_blud_id')->constrained('unit_bluds')->cascadeOnUpdate()->restrictOnDelete();
                $table->unsignedSmallInteger('tahun_anggaran');
                $table->string('nomor', 100)->unique();
                $table->unsignedTinyInteger('bulan');
                $table->date('tanggal_dibuat');
                $table->text('uraian')->nullable();
                $table->bigInteger('total_jumlah')->default(0);
                $table->string('status', 30)->default('draft');
                $table->unsignedBigInteger('disahkan_oleh')->nullable();
                $table->timestamp('disahkan_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['unit_blud_id', 'tahun_anggaran']);
            });
        }

        if (!Schema::hasTable('lpj_pengeluaran_up_items')) {
            Schema::create('lpj_pengeluaran_up_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lpj_pengeluaran_up_id')->constrained('lpj_pengeluaran_ups')->cascadeOnDelete();
                $table->unsignedBigInteger('bku_bendahara_pengeluaran_id');
                $table->string('no_transaksi', 255)->nullable();
                $table->date('tanggal')->nullable();
                $table->string('kode_rekening', 100)->nullable();
                $table->text('uraian')->nullable();
                $table->bigInteger('jumlah')->default(0);
                $table->timestamps();

                $table->index('bku_bendahara_pengeluaran_id');
            });
        }
    }

    private function generateNomor(int $unitId, string $tanggal, int $tahun): string
    {
        $roman = RekeningBludOptions::romanMonth($tanggal);
        $unitCode = '9999' . str_pad((string) $unitId, 8, '0', STR_PAD_LEFT);
        $seq = LpjPengeluaranUp::withTrashed()
            ->where('unit_blud_id', $unitId)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/LPJ-UPGU/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = LpjPengeluaranUp::withTrashed()->where('nomor', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
