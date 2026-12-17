<?php

namespace App\Http\Controllers;

use App\Models\PenetapanUp;
use App\Models\UnitBlud;
use App\Models\Up;
use App\Models\User;
use App\Support\RekeningBludOptions;
use App\Support\SaldoRekeningBludCalculator;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PencairanUpController extends Controller
{
    public function index(?Request $request = null, ?SaldoRekeningBludCalculator $saldoCalculator = null)
    {
        PpdUpController::ensureSchema();

        $request ??= request();
        $saldoCalculator ??= app(SaldoRekeningBludCalculator::class);
        $tahun = TahunAnggaran::selected($request);

        [$canFilterUnit, $unitOptions, $unitBlud] = RekeningBludOptions::resolveUnitContext($request);
        $unitId = $unitBlud?->id;

        $ppdUps = $unitId
            ? Up::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with('unitBlud')->orderByDesc('id')->get()
            : collect();
        $opdUps = $unitId
            ? Up::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with('unitBlud')->whereNotNull('no_opd')->orderByDesc('id')->get()
            : collect();
        $spdUps = $unitId
            ? Up::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->with('unitBlud')->whereNotNull('no_spd')->orderByDesc('id')->get()
            : collect();

        $bendaharaUser = User::whereRaw('LOWER(upt) = ?', [strtolower(trim((string) ($unitBlud?->nama ?? auth()->user()->upt)))])
            ->withRole('Bendahara Pengeluaran')
            ->first();

        $penetapanUp = ($unitId && Schema::hasTable('penetapan_ups'))
            ? PenetapanUp::where('unit_blud_id', $unitId)->where('tahun_anggaran', $tahun)->first()
            : null;

        [$rekeningAsalOptions, $rekeningTujuanOptions] = RekeningBludOptions::optionsForUnit($unitId);
        $rekeningCards = RekeningBludOptions::balanceCardsForUnit($unitId, $tahun, $saldoCalculator);
        $defaultTanggalSppd = (int) Carbon::now('Asia/Jakarta')->year === $tahun
            ? Carbon::now('Asia/Jakarta')->toDateString()
            : sprintf('%04d-01-01', $tahun);

        return view('pencairan-up', [
            'ppdUps' => $ppdUps,
            'opdUps' => $opdUps,
            'spdUps' => $spdUps,
            'canFilterUnit' => $canFilterUnit,
            'unitOptions' => $unitOptions,
            'selectedUnit' => $unitBlud,
            'bendaharaUser' => $bendaharaUser,
            'penetapanUp' => $penetapanUp,
            'rekeningCards' => $rekeningCards,
            'rekeningAsalOptions' => $rekeningAsalOptions,
            'rekeningTujuanOptions' => $rekeningTujuanOptions,
            'defaultTanggalSppd' => $defaultTanggalSppd,
            'tahun' => $tahun,
        ]);
    }

    public function registerPdf(Request $request)
    {
        PpdUpController::ensureSchema();

        $tahun = TahunAnggaran::selected($request);
        [, , $unitBlud] = RekeningBludOptions::resolveUnitContext($request);
        $unitId = $unitBlud?->id;

        $ppdUps = $unitId
            ? Up::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->orderBy('id')->get()
            : collect();

        $pdf = Pdf::loadView('pdf.register-up', [
            'unitBlud' => $unitBlud,
            'tahun' => $tahun,
            'ppdUps' => $ppdUps,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Register-UP-' . Str::slug($unitBlud?->nama ?? 'unit') . '-' . $tahun . '.pdf');
    }
}
