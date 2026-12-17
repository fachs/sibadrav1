<?php

namespace App\Http\Controllers;

use App\Models\PenetapanUp;
use App\Models\RekeningBlud;
use App\Models\UnitBlud;
use App\Models\Up;
use App\Support\TahunAnggaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class PencairanUpController extends Controller
{
    public function index()
    {
        PpdUpController::ensureSchema();

        $user = auth()->user();
        $tahun = TahunAnggaran::selected();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        $ppdUpsQuery = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->orderByDesc('id');
        $opdUpsQuery = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->whereNotNull('no_opd')->orderByDesc('id');
        $spdUpsQuery = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->whereNotNull('no_spd')->orderByDesc('id');

        if (!$isDinkes) {
            if (!$unitBlud) {
                $ppdUpsQuery->whereRaw('1 = 0');
                $opdUpsQuery->whereRaw('1 = 0');
                $spdUpsQuery->whereRaw('1 = 0');
            } else {
                $ppdUpsQuery->where('unit_blud_id', $unitBlud->id);
                $opdUpsQuery->where('unit_blud_id', $unitBlud->id);
                $spdUpsQuery->where('unit_blud_id', $unitBlud->id);
            }
        }

        $bendaharaUser = \App\Models\User::whereRaw('LOWER(upt) = ?', [strtolower(trim((string) $user->upt))])
            ->withRole('Bendahara Pengeluaran')
            ->first();

        $penetapanUp = ($unitBlud && Schema::hasTable('penetapan_ups'))
            ? PenetapanUp::where('unit_blud_id', $unitBlud->id)
                ->where('tahun_anggaran', $tahun)
                ->first()
            : null;

        [$rekeningAsalOptions, $rekeningTujuanOptions] = $this->buildRekeningOptions($unitBlud?->id);
        $defaultTanggalSppd = (int) Carbon::now('Asia/Jakarta')->year === $tahun
            ? Carbon::now('Asia/Jakarta')->toDateString()
            : sprintf('%04d-01-01', $tahun);

        return view('pencairan-up', [
            'ppdUps' => $ppdUpsQuery->get(),
            'opdUps' => $opdUpsQuery->get(),
            'spdUps' => $spdUpsQuery->get(),
            'bendaharaUser' => $bendaharaUser,
            'penetapanUp' => $penetapanUp,
            'rekeningAsalOptions' => $rekeningAsalOptions,
            'rekeningTujuanOptions' => $rekeningTujuanOptions,
            'defaultTanggalSppd' => $defaultTanggalSppd,
            'tahun' => $tahun,
        ]);
    }

    private function buildRekeningOptions(?int $unitBludId): array
    {
        $asal = [];
        $tujuan = [];

        if ($unitBludId && Schema::hasTable('rekening_bluds')) {
            $records = RekeningBlud::where('unit_blud_id', $unitBludId)->orderBy('id')->get();
            foreach ($records as $rek) {
                $opt = [
                    'value' => 'id:' . $rek->id,
                    'label' => $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                    'jenis' => $rek->jenis,
                ];
                if ($rek->jenis === RekeningBlud::JENIS_PENGELUARAN) {
                    $tujuan[] = $opt;
                } else {
                    $asal[] = $opt;
                }
            }
            // Also make all unit accounts available if one side was empty
            if (empty($asal)) {
                foreach ($records as $rek) {
                    $asal[] = [
                        'value' => 'id:' . $rek->id,
                        'label' => $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                        'jenis' => $rek->jenis,
                    ];
                }
            }
            if (empty($tujuan)) {
                foreach ($records as $rek) {
                    $tujuan[] = [
                        'value' => 'id:' . $rek->id,
                        'label' => $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                        'jenis' => $rek->jenis,
                    ];
                }
            }
        }

        if (empty($asal)) {
            $asal = [
                ['value' => 'jenis:' . RekeningBlud::JENIS_BLUD, 'label' => RekeningBlud::JENIS_BLUD, 'jenis' => RekeningBlud::JENIS_BLUD],
                ['value' => 'jenis:' . RekeningBlud::JENIS_PENERIMAAN, 'label' => RekeningBlud::JENIS_PENERIMAAN, 'jenis' => RekeningBlud::JENIS_PENERIMAAN],
            ];
        }

        if (empty($tujuan)) {
            $tujuan = [
                ['value' => 'jenis:' . RekeningBlud::JENIS_PENGELUARAN, 'label' => RekeningBlud::JENIS_PENGELUARAN, 'jenis' => RekeningBlud::JENIS_PENGELUARAN],
            ];
        }

        return [$asal, $tujuan];
    }
}
