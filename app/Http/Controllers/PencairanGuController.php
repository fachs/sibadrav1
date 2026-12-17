<?php

namespace App\Http\Controllers;

use App\Models\OpdGu;
use App\Models\PenetapanUp;
use App\Models\PpdGu;
use App\Models\SpdGu;
use App\Models\UnitBlud;
use App\Models\Up;
use App\Support\RekeningBludOptions;
use App\Support\TahunAnggaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class PencairanGuController extends Controller
{
    public function index()
    {
        PpdGuController::ensureSchema();

        $user = auth()->user();
        $tahun = TahunAnggaran::selected();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        $ppdGusQuery = PpdGu::where('tahun_anggaran', $tahun)->with(['unitBlud', 'opdGu'])->orderByDesc('id');
        $opdGusQuery = OpdGu::where('tahun_anggaran', $tahun)->with(['unitBlud', 'ppdGu', 'spdGu'])->orderByDesc('id');
        $spdGusQuery = SpdGu::where('tahun_anggaran', $tahun)->with(['unitBlud', 'opdGu.ppdGu'])->orderByDesc('id');

        if (!$isDinkes) {
            if (!$unitBlud) {
                $ppdGusQuery->whereRaw('1 = 0');
                $opdGusQuery->whereRaw('1 = 0');
                $spdGusQuery->whereRaw('1 = 0');
            } else {
                $ppdGusQuery->where('unit_blud_id', $unitBlud->id);
                $opdGusQuery->where('unit_blud_id', $unitBlud->id);
                $spdGusQuery->where('unit_blud_id', $unitBlud->id);
            }
        }

        $nilaiUp = 0;
        if ($unitBlud) {
            $nilaiUp = (int) Up::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitBlud->id)->sum('jumlah');
            if ($nilaiUp <= 0 && Schema::hasTable('penetapan_ups')) {
                $nilaiUp = (int) (PenetapanUp::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitBlud->id)->value('besaran_up') ?? 0);
            }
        }

        [$rekeningAsalOptions, $rekeningTujuanOptions] = RekeningBludOptions::optionsForUnit($unitBlud?->id);
        $defaultTanggalSppd = (int) Carbon::now('Asia/Jakarta')->year === $tahun
            ? Carbon::now('Asia/Jakarta')->toDateString()
            : sprintf('%04d-01-01', $tahun);

        return view('pencairan-gu', [
            'ppdGus' => $ppdGusQuery->get(),
            'opdGus' => $opdGusQuery->get(),
            'spdGus' => $spdGusQuery->get(),
            'rekeningAsalOptions' => $rekeningAsalOptions,
            'rekeningTujuanOptions' => $rekeningTujuanOptions,
            'defaultTanggalSppd' => $defaultTanggalSppd,
            'nilaiUp' => $nilaiUp,
            'sisaUp' => $nilaiUp,
            'tahun' => $tahun,
        ]);
    }
}
