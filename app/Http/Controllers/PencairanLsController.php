<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\OpdLs;
use App\Models\PpdLs;
use App\Models\Rekanan;
use App\Models\RekeningBlud;
use App\Models\RencanaKebutuhan;
use App\Models\SpdLs;
use App\Models\UnitBlud;
use App\Support\RekeningBludOptions;
use App\Support\SaldoRekeningBludCalculator;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PencairanLsController extends Controller
{
    public function index(Request $request, SaldoRekeningBludCalculator $saldoCalculator)
    {
        PpdLsController::ensureSchema();

        $user = auth()->user();
        $tahun = TahunAnggaran::selected($request);
        $canFilterUnit = $user->isDinasKesehatan() || $user->hasAnyRole(['Superuser', 'Perencanaan', 'Kepala Dinas', 'Sekretaris Dinas']);

        $unitOptions = $canFilterUnit ? UnitBlud::orderBy('nama')->get() : collect();
        if ($canFilterUnit) {
            $requestedUnitId = $request->input('unit_blud_id');
            $unitBlud = $requestedUnitId ? UnitBlud::find($requestedUnitId) : $unitOptions->first();
        } else {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
        }

        $unitId = $unitBlud?->id;

        $ppdLss = $unitId
            ? PpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with(['unitBlud', 'rekanan', 'opdLs.spdLs'])->orderByDesc('id')->get()
            : collect();
        $opdLss = $unitId
            ? OpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with(['unitBlud', 'ppdLs.rekanan', 'spdLs'])->orderByDesc('id')->get()
            : collect();
        $spdLss = $unitId
            ? SpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with(['unitBlud', 'opdLs.ppdLs.rekanan'])->orderByDesc('id')->get()
            : collect();

        $rekanans = ($unitId && Schema::hasTable('rekanans'))
            ? Rekanan::where('unit_blud_id', $unitId)->orderBy('nama')->get()
            : collect();

        // Prepare Kode Rekening Belanja options + Rincian RBA options
        $rbaRows = $unitBlud
            ? RencanaKebutuhan::with('akuns')
                ->where('tahun_anggaran', (string) $tahun)
                ->whereRaw('LOWER(nama_blud) = ?', [strtolower(trim((string) $unitBlud->nama))])
                ->whereNotNull('akun_id')
                ->get()
            : collect();

        $kodeRekeningOptions = $rbaRows->filter(fn ($r) => $r->akuns && $r->akuns->kode_rek)
            ->groupBy('akun_id')
            ->map(function ($items) {
                $first = $items->first();
                return [
                    'kode' => $first->akuns->kode_rek,
                    'uraian' => $first->akuns->uraian,
                    'pagu' => (int) $items->sum('active_jumlah_harga'),
                    'rba_id' => null,
                ];
            })
            ->values();

        if ($kodeRekeningOptions->isEmpty() && Schema::hasTable('akuns')) {
            $kodeRekeningOptions = Akun::where('kode_rek', 'like', '5.%')
                ->orderBy('kode_rek')
                ->limit(150)
                ->get()
                ->map(fn ($a) => [
                    'kode' => $a->kode_rek,
                    'uraian' => $a->uraian,
                    'pagu' => 0,
                    'rba_id' => null,
                ])->values();
        }

        $rincianRbaOptions = $rbaRows->filter(fn ($r) => $r->akuns && $r->akuns->kode_rek)
            ->map(fn ($r) => [
                'kode' => $r->akuns->kode_rek,
                'uraian' => trim(($r->uraian ?: $r->akuns->uraian) . ($r->subkegiatan ? ' [' . $r->subkegiatan . ']' : '')),
                'item_uraian' => $r->uraian ?: $r->akuns->uraian,
                'pagu' => (int) $r->active_jumlah_harga,
                'rba_id' => $r->id,
            ])
            ->values();

        // Prepare 3 bank account cards
        $rekeningCards = $this->buildRekeningCards($unitId, $tahun, $saldoCalculator);
        [$rekeningSumberOptions] = RekeningBludOptions::optionsForUnit($unitId);

        $defaultTanggal = (int) Carbon::now('Asia/Jakarta')->year === $tahun
            ? Carbon::now('Asia/Jakarta')->toDateString()
            : sprintf('%04d-01-01', $tahun);

        $rbaCount = $rbaRows->count();
        $totalRbaPagu = (int) $rbaRows->sum('active_jumlah_harga');

        return view('pencairan-ls', [
            'tahun' => $tahun,
            'canFilterUnit' => $canFilterUnit,
            'unitOptions' => $unitOptions,
            'selectedUnit' => $unitBlud,
            'rbaCount' => $rbaCount,
            'totalRbaPagu' => $totalRbaPagu,
            'ppdLss' => $ppdLss,
            'opdLss' => $opdLss,
            'spdLss' => $spdLss,
            'rekanans' => $rekanans,
            'kodeRekeningOptions' => $kodeRekeningOptions->all(),
            'rincianRbaOptions' => $rincianRbaOptions->all(),
            'rekeningCards' => $rekeningCards,
            'rekeningSumberOptions' => $rekeningSumberOptions,
            'taxRates' => PpdLsController::TAX_RATES,
            'defaultTanggal' => $defaultTanggal,
        ]);
    }

    public function registerPdf(Request $request)
    {
        PpdLsController::ensureSchema();

        $user = auth()->user();
        $tahun = TahunAnggaran::selected($request);
        $canFilterUnit = $user->isDinasKesehatan() || $user->hasAnyRole(['Superuser', 'Perencanaan', 'Kepala Dinas', 'Sekretaris Dinas']);

        if ($canFilterUnit && $request->filled('unit_blud_id')) {
            $unitBlud = UnitBlud::findOrFail($request->input('unit_blud_id'));
        } else {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
            if (!$unitBlud && $canFilterUnit) {
                $unitBlud = UnitBlud::orderBy('nama')->first();
            }
        }

        $unitId = $unitBlud?->id;
        $ppdLss = $unitId
            ? PpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with(['rekanan', 'opdLs.spdLs'])->orderBy('id')->get()
            : collect();

        $pdf = Pdf::loadView('pdf.register-ls', [
            'unitBlud' => $unitBlud,
            'tahun' => $tahun,
            'ppdLss' => $ppdLss,
        ])->setPaper('a4', 'landscape');

        $slug = \Illuminate\Support\Str::slug($unitBlud?->nama ?? 'unit');

        return $pdf->download("Register-LS-{$slug}-{$tahun}.pdf");
    }

    private function buildRekeningCards(?int $unitId, int $tahun, SaldoRekeningBludCalculator $saldoCalculator): array
    {
        $definitions = [
            RekeningBlud::JENIS_BLUD => 'Rekening BLUD',
            RekeningBlud::JENIS_PENERIMAAN => 'Rekening Penerimaan',
            RekeningBlud::JENIS_PENGELUARAN => 'Rekening Pengeluaran',
        ];

        $cards = [];
        foreach ($definitions as $jenis => $title) {
            $cards[$jenis] = [
                'title' => $title,
                'subtitle' => 'Belum diatur',
                'saldo' => 0.0,
            ];
        }

        if (!$unitId || !Schema::hasTable('rekening_bluds')) {
            return array_values($cards);
        }

        $mutations = [];
        try {
            $mutations = $saldoCalculator->mutationsForUnit($unitId, $tahun);
        } catch (\Throwable $e) {
            $mutations = [];
        }

        $records = RekeningBlud::where('unit_blud_id', $unitId)->orderBy('id')->get()->keyBy('jenis');
        foreach ($definitions as $jenis => $title) {
            $rek = $records->get($jenis);
            if ($rek) {
                $saldo = isset($mutations[$jenis])
                    ? $saldoCalculator->syncRekeningSaldo($rek, $mutations[$jenis])
                    : (float) ($rek->saldo ?? 0);
                $cards[$jenis]['subtitle'] = trim($rek->nama_bank . ($rek->nomor_rekening ? ' - ' . $rek->nomor_rekening : ''));
                $cards[$jenis]['saldo'] = $saldo;
            }
        }

        return array_values($cards);
    }
}
