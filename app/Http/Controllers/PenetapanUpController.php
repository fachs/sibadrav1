<?php

namespace App\Http\Controllers;

use App\Models\PenetapanUp;
use App\Models\UnitBlud;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenetapanUpController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureSchema();

        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $tahun = TahunAnggaran::selected();
        $unitBluds = $isDinkes ? UnitBlud::orderBy('nama')->get() : collect();
        $unitBlud = $this->resolveUnit($request, $unitBluds, $isDinkes);

        $saved = $unitBlud
            ? PenetapanUp::where('unit_blud_id', $unitBlud->id)->where('tahun_anggaran', $tahun)->first()
            : null;

        $belanjaRows = $unitBlud ? $this->buildBelanjaRows($unitBlud, $tahun, $saved?->alokasi_metode_bayar ?? []) : [];

        $totalBelanja = array_sum(array_column($belanjaRows, 'total_anggaran'));
        $totalUpGu = array_sum(array_column($belanjaRows, 'up_gu'));
        $totalLs = array_sum(array_column($belanjaRows, 'ls'));

        $metode = old('metode', $saved?->metode ?? PenetapanUp::METODE_PAGU);
        $frekuensi = (int) old('frekuensi_penggantian', $saved?->frekuensi_penggantian ?? 12);
        if ($frekuensi < 1) {
            $frekuensi = 12;
        }

        $batasPagu = PenetapanUp::batasMaksimalDariPagu($totalBelanja);
        $batasRencana = $frekuensi > 0 ? floor($totalUpGu / $frekuensi) : 0.0;
        $batasAktif = $metode === PenetapanUp::METODE_RENCANA ? $batasRencana : $batasPagu;

        $besaranUp = old('besaran_up');
        if ($besaranUp === null) {
            $besaranUp = $saved ? (float) $saved->besaran_up : $batasAktif;
        } else {
            $besaranUp = (float) ($this->normalizeMoney($besaranUp) ?? 0);
        }

        return view('penetapan-up', [
            'tahun' => $tahun,
            'isDinkes' => $isDinkes,
            'unitBluds' => $unitBluds,
            'unitBlud' => $unitBlud,
            'saved' => $saved,
            'belanjaRows' => $belanjaRows,
            'totalBelanja' => $totalBelanja,
            'totalUpGu' => $totalUpGu,
            'totalLs' => $totalLs,
            'metode' => $metode,
            'frekuensi' => $frekuensi,
            'batasPagu' => $batasPagu,
            'batasRencana' => $batasRencana,
            'batasAktif' => $batasAktif,
            'besaranUp' => $besaranUp,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureSchema();

        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $tahun = TahunAnggaran::selected();
        $unitBluds = $isDinkes ? UnitBlud::orderBy('nama')->get() : collect();
        $unitBlud = $this->resolveUnit($request, $unitBluds, $isDinkes);

        if (!$unitBlud) {
            return back()->withErrors(['unit_blud_id' => 'Unit BLUD belum terdaftar atau belum dipilih.'])->withInput();
        }

        $request->merge([
            'besaran_up' => $this->normalizeMoney($request->input('besaran_up')),
        ]);

        $rawAlokasi = $request->input('alokasi', []);
        $validated = $request->validate([
            'unit_blud_id' => ['nullable', 'integer', Rule::exists('unit_bluds', 'id')],
            'metode' => ['required', Rule::in([PenetapanUp::METODE_PAGU, PenetapanUp::METODE_RENCANA])],
            'frekuensi_penggantian' => ['required', 'integer', 'min:1', 'max:365'],
            'besaran_up' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'no_sk' => ['nullable', 'string', 'max:150'],
            'tanggal_sk' => ['nullable', 'date'],
        ], [
            'metode.required' => 'Pilih metode penetapan UP.',
            'frekuensi_penggantian.min' => 'Rencana penggantian UP minimal 1 kali.',
            'besaran_up.required' => 'Besaran UP yang ditetapkan wajib diisi.',
        ]);

        $alokasiMap = [];
        if (is_array($rawAlokasi)) {
            foreach ($rawAlokasi as $kodeRek => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $mode = ($row['mode'] ?? 'UP/GU') === 'LS' ? 'LS' : 'UP/GU';
                $upGuVal = (float) ($this->normalizeMoney($row['up_gu'] ?? 0) ?? 0);
                $alokasiMap[(string) $kodeRek] = [
                    'mode' => $mode,
                    'up_gu' => max(0.0, $upGuVal),
                ];
            }
        }

        $belanjaRows = $this->buildBelanjaRows($unitBlud, $tahun, $alokasiMap);
        $totalBelanja = array_sum(array_column($belanjaRows, 'total_anggaran'));
        $totalUpGu = array_sum(array_column($belanjaRows, 'up_gu'));
        $totalLs = array_sum(array_column($belanjaRows, 'ls'));

        $frekuensi = (int) $validated['frekuensi_penggantian'];
        $batasMaksimal = $validated['metode'] === PenetapanUp::METODE_RENCANA
            ? ($frekuensi > 0 ? floor($totalUpGu / $frekuensi) : 0.0)
            : PenetapanUp::batasMaksimalDariPagu($totalBelanja);

        $besaranUp = round((float) $validated['besaran_up'], 2);
        if (round($besaranUp - $batasMaksimal, 2) > 0) {
            throw ValidationException::withMessages([
                'besaran_up' => sprintf(
                    'Besaran UP yang ditetapkan (Rp %s) tidak boleh melebihi batas perhitungan maksimal (Rp %s).',
                    number_format($besaranUp, 0, ',', '.'),
                    number_format($batasMaksimal, 0, ',', '.')
                ),
            ]);
        }

        $persistedAlokasi = [];
        foreach ($belanjaRows as $bRow) {
            $persistedAlokasi[$bRow['kode_rek']] = [
                'mode' => $bRow['mode'],
                'up_gu' => $bRow['up_gu'],
                'ls' => $bRow['ls'],
            ];
        }

        PenetapanUp::updateOrCreate(
            ['unit_blud_id' => $unitBlud->id, 'tahun_anggaran' => $tahun],
            [
                'metode' => $validated['metode'],
                'frekuensi_penggantian' => $frekuensi,
                'alokasi_metode_bayar' => $persistedAlokasi,
                'total_belanja' => round($totalBelanja, 2),
                'total_ls' => round($totalLs, 2),
                'total_up_gu' => round($totalUpGu, 2),
                'batas_maksimal' => round($batasMaksimal, 2),
                'besaran_up' => $besaranUp,
                'no_sk' => filled($validated['no_sk'] ?? null) ? trim((string) $validated['no_sk']) : null,
                'tanggal_sk' => $validated['tanggal_sk'] ?? null,
                'updated_by' => $user->id,
            ]
        );

        return redirect()->route('penetapan-up.index', $isDinkes ? ['unit_blud_id' => $unitBlud->id] : [])
            ->with('success', 'Penetapan Uang Persediaan (UP) berhasil disimpan.');
    }

    public function downloadTemplateSk(Request $request)
    {
        $this->ensureSchema();

        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $tahun = TahunAnggaran::selected();
        $unitBluds = $isDinkes ? UnitBlud::orderBy('nama')->get() : collect();
        $unitBlud = $this->resolveUnit($request, $unitBluds, $isDinkes);

        abort_if(!$unitBlud, 404, 'Unit BLUD tidak ditemukan.');

        $saved = PenetapanUp::where('unit_blud_id', $unitBlud->id)->where('tahun_anggaran', $tahun)->first();
        $belanjaRows = $this->buildBelanjaRows($unitBlud, $tahun, $saved?->alokasi_metode_bayar ?? []);
        $totalBelanja = array_sum(array_column($belanjaRows, 'total_anggaran'));
        $totalUpGu = array_sum(array_column($belanjaRows, 'up_gu'));

        $metode = $request->query('metode', $saved?->metode ?? PenetapanUp::METODE_PAGU);
        $frekuensi = max(1, (int) $request->query('frekuensi', $saved?->frekuensi_penggantian ?? 12));
        $batasMaksimal = $metode === PenetapanUp::METODE_RENCANA
            ? floor($totalUpGu / $frekuensi)
            : PenetapanUp::batasMaksimalDariPagu($totalBelanja);

        $besaranQuery = $this->normalizeMoney($request->query('besaran_up'));
        $besaranUp = $besaranQuery !== null ? (float) $besaranQuery : ($saved ? (float) $saved->besaran_up : $batasMaksimal);
        $noSk = trim((string) $request->query('no_sk', $saved?->no_sk ?? ''));
        $tanggalSk = $request->query('tanggal_sk', $saved?->tanggal_sk?->format('Y-m-d'));

        $pdf = Pdf::loadView('pdf.sk-penetapan-up', [
            'unitBlud' => $unitBlud,
            'tahun' => $tahun,
            'metode' => $metode,
            'frekuensi' => $frekuensi,
            'totalBelanja' => $totalBelanja,
            'totalUpGu' => $totalUpGu,
            'batasMaksimal' => $batasMaksimal,
            'besaranUp' => $besaranUp,
            'noSk' => $noSk,
            'tanggalSk' => $tanggalSk,
        ])->setPaper('a4', 'portrait');

        $slug = str_replace(' ', '-', strtolower($unitBlud->nama));

        return $pdf->download("Template-SK-Penetapan-UP-{$slug}-{$tahun}.pdf");
    }

    private function resolveUnit(Request $request, $unitBluds, bool $isDinkes): ?UnitBlud
    {
        if ($isDinkes) {
            if ($request->filled('unit_blud_id')) {
                return $unitBluds->firstWhere('id', (int) $request->input('unit_blud_id'));
            }

            return $unitBluds->first();
        }

        return UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) auth()->user()->upt))])->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildBelanjaRows(UnitBlud $unitBlud, int $tahun, array $savedAlokasi): array
    {
        $rows = DB::table('rencana_kebutuhans as r')
            ->join('akuns as a', 'r.akun_id', '=', 'a.id')
            ->whereNull('r.deleted_at')
            ->where('r.tahun_anggaran', (string) $tahun)
            ->where('a.kode_rek', 'like', '5.%')
            ->whereRaw('LOWER(r.nama_blud) = ?', [strtolower(trim($unitBlud->nama))])
            ->where(function ($query) {
                $query->whereNull('r.is_hasil_perubahan')
                    ->orWhere('r.is_hasil_perubahan', false)
                    ->orWhere('r.status_perubahan', 'verified');
            })
            ->selectRaw("a.kode_rek, a.uraian, SUM(CASE WHEN r.status_perubahan = 'verified' THEN COALESCE(r.jumlah_harga_perubahan, r.jumlah_harga) ELSE r.jumlah_harga END) AS total_anggaran")
            ->groupBy('a.kode_rek', 'a.uraian')
            ->orderBy('a.kode_rek')
            ->get();

        return $rows->map(function ($row) use ($savedAlokasi) {
            $kode = (string) $row->kode_rek;
            $total = round((float) $row->total_anggaran, 2);
            $defaultLs = str_starts_with($kode, '5.1.01.') || str_starts_with($kode, '5.2.');
            $alloc = $savedAlokasi[$kode] ?? null;

            if (is_array($alloc)) {
                $mode = ($alloc['mode'] ?? 'UP/GU') === 'LS' ? 'LS' : 'UP/GU';
                $upGu = min($total, max(0.0, (float) ($alloc['up_gu'] ?? ($mode === 'UP/GU' ? $total : 0.0))));
                if ($mode === 'LS' && !isset($alloc['up_gu'])) {
                    $upGu = 0.0;
                }
            } else {
                $mode = $defaultLs ? 'LS' : 'UP/GU';
                $upGu = $mode === 'UP/GU' ? $total : 0.0;
            }
            $ls = max(0.0, round($total - $upGu, 2));

            return [
                'kode_rek' => $kode,
                'uraian' => (string) $row->uraian,
                'mode' => $upGu > 0 && $ls === 0.0 ? 'UP/GU' : ($upGu === 0.0 ? 'LS' : $mode),
                'up_gu' => round($upGu, 2),
                'ls' => $ls,
                'total_anggaran' => $total,
            ];
        })->values()->all();
    }

    private function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        if (!Schema::hasTable('penetapan_ups')) {
            Schema::create('penetapan_ups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('unit_blud_id');
                $table->integer('tahun_anggaran');
                $table->string('metode', 50)->default(PenetapanUp::METODE_PAGU);
                $table->integer('frekuensi_penggantian')->default(12);
                $table->json('alokasi_metode_bayar')->nullable();
                $table->decimal('total_belanja', 18, 2)->default(0);
                $table->decimal('total_ls', 18, 2)->default(0);
                $table->decimal('total_up_gu', 18, 2)->default(0);
                $table->decimal('batas_maksimal', 18, 2)->default(0);
                $table->decimal('besaran_up', 18, 2)->default(0);
                $table->string('no_sk', 150)->nullable();
                $table->date('tanggal_sk')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['unit_blud_id', 'tahun_anggaran'], 'penetapan_ups_unit_tahun_unique');
            });
        }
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
}
