<?php

namespace App\Http\Controllers;

use App\Models\OpdGu;
use App\Models\PenetapanUp;
use App\Models\PpdGu;
use App\Models\SpdGu;
use App\Models\Up;
use App\Support\RekeningBludOptions;
use App\Support\SaldoRekeningBludCalculator;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PencairanGuController extends Controller
{
    public function index(?Request $request = null, ?SaldoRekeningBludCalculator $saldoCalculator = null)
    {
        PpdGuController::ensureSchema();

        $request ??= request();
        $saldoCalculator ??= app(SaldoRekeningBludCalculator::class);
        $tahun = TahunAnggaran::selected($request);

        [$canFilterUnit, $unitOptions, $unitBlud] = RekeningBludOptions::resolveUnitContext($request);
        $unitId = $unitBlud?->id;

        $ppdGus = $unitId
            ? PpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with(['unitBlud', 'opdGu.spdGu'])->orderByDesc('id')->get()
            : collect();
        $opdGus = $unitId
            ? OpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with(['unitBlud', 'ppdGu', 'spdGu'])->orderByDesc('id')->get()
            : collect();
        $spdGus = $unitId
            ? SpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with(['unitBlud', 'opdGu.ppdGu'])->orderByDesc('id')->get()
            : collect();

        $nilaiUp = 0;
        if ($unitId) {
            $nilaiUp = (int) Up::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->sum('jumlah');
            if ($nilaiUp <= 0 && Schema::hasTable('penetapan_ups')) {
                $nilaiUp = (int) (PenetapanUp::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->value('besaran_up') ?? 0);
            }
        }

        [$rekeningAsalOptions, $rekeningTujuanOptions] = RekeningBludOptions::optionsForUnit($unitId);
        $rekeningCards = RekeningBludOptions::balanceCardsForUnit($unitId, $tahun, $saldoCalculator);
        $defaultTanggalSppd = (int) Carbon::now('Asia/Jakarta')->year === $tahun
            ? Carbon::now('Asia/Jakarta')->toDateString()
            : sprintf('%04d-01-01', $tahun);

        return view('pencairan-gu', [
            'ppdGus' => $ppdGus,
            'opdGus' => $opdGus,
            'spdGus' => $spdGus,
            'canFilterUnit' => $canFilterUnit,
            'unitOptions' => $unitOptions,
            'selectedUnit' => $unitBlud,
            'rekeningCards' => $rekeningCards,
            'rekeningAsalOptions' => $rekeningAsalOptions,
            'rekeningTujuanOptions' => $rekeningTujuanOptions,
            'defaultTanggalSppd' => $defaultTanggalSppd,
            'nilaiUp' => $nilaiUp,
            'sisaUp' => $nilaiUp,
            'tahun' => $tahun,
        ]);
    }

    public function registerPdf(Request $request)
    {
        PpdGuController::ensureSchema();

        $tahun = TahunAnggaran::selected($request);
        [, , $unitBlud] = RekeningBludOptions::resolveUnitContext($request);
        $unitId = $unitBlud?->id;

        $ppdGus = $unitId
            ? PpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with('opdGu.spdGu')->orderBy('id')->get()
            : collect();

        $pdf = Pdf::loadView('pdf.register-gu', [
            'unitBlud' => $unitBlud,
            'tahun' => $tahun,
            'ppdGus' => $ppdGus,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Register-GU-' . Str::slug($unitBlud?->nama ?? 'unit') . '-' . $tahun . '.pdf');
    }
}
