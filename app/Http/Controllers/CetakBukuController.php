<?php

namespace App\Http\Controllers;

use App\Models\Penerimaan;
use App\Models\UnitBlud;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Pengembalian; // pastikan ada di atas

class CetakBukuController extends Controller
{
    private const BULAN_LIST = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private function canViewBkuPenerimaan($user): bool
    {
        return $user->hasAnyRole([
            'Superuser', 'Perencanaan', 'Kepala Dinas', 'Sekretaris Dinas', 'Dinas', 'Dinas Kesehatan',
        ]) || $user->isDinasKesehatan();
    }

    private function buildBkuPenerimaanData(Request $request): array
    {
        $selectedPeriode = $request->get('periode');
        $selectedUnitBludId = $request->get('unit_blud_id');
        $user = auth()->user();
        $tahun = \App\Support\TahunAnggaran::selected();
        $isDinkes = $this->canViewBkuPenerimaan($user);
        $unitBludId = null;

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
            if (!$unitBlud) {
                abort(404, 'Unit BLUD tidak ditemukan berdasarkan UPT user.');
            }
            $unitBludId = $unitBlud->id;
        }

        $totalPenerimaanQuery = Penerimaan::query()->where('tahun_anggaran', $tahun);
        $totalPengembalianQuery = Pengembalian::with(['rincians', 'penerimaan.transaksis'])
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_anggaran', (string) $tahun)
                    ->orWhere(function ($q2) use ($tahun) {
                        $q2->whereNull('tahun_anggaran')
                            ->whereHas('penerimaan', fn ($pq) => $pq->where('tahun_anggaran', $tahun));
                    });
            });
        $penerimaanQuery = Penerimaan::with(['transaksis', 'unitBlud'])->where('tahun_anggaran', $tahun);

        if (!$isDinkes && $unitBludId) {
            $totalPenerimaanQuery->where('unit_blud_id', $unitBludId);
            $totalPengembalianQuery->where('unit_blud_id', $unitBludId);
            $penerimaanQuery->where('unit_blud_id', $unitBludId);
        }

        if ($isDinkes && !empty($selectedUnitBludId)) {
            $totalPenerimaanQuery->where('unit_blud_id', $selectedUnitBludId);
            $totalPengembalianQuery->where('unit_blud_id', $selectedUnitBludId);
            $penerimaanQuery->where('unit_blud_id', $selectedUnitBludId);
        }

        if ($selectedPeriode) {
            $bulanIdx = array_search($selectedPeriode, self::BULAN_LIST, true);
            $bulanNum = $bulanIdx === false ? null : ($bulanIdx + 1);
            $totalPenerimaanQuery->where('periode', $selectedPeriode);
            $penerimaanQuery->where('periode', $selectedPeriode);
            $totalPengembalianQuery->where(function ($q) use ($selectedPeriode, $bulanNum) {
                if ($bulanNum !== null) {
                    $q->whereMonth('tanggal', $bulanNum);
                }
                $q->orWhereHas('penerimaan', function ($pq) use ($selectedPeriode) {
                    $pq->where('periode', $selectedPeriode);
                });
            });
        }

        $penerimaans = $penerimaanQuery->orderBy('tanggal_terima')->get();

        $penyetorans = $penerimaans
            ->filter(fn ($p) => !empty($p->tanggal_setor))
            ->map(fn ($p) => (object) [
                'tanggal' => $p->tanggal_setor,
                'jumlah' => $p->jumlah,
                'nomor' => $p->nomor_tbp,
                'penerimaan' => $p,
                'unit_blud_id' => $p->unit_blud_id,
            ])
            ->values();

        $totalPenerimaan = (float) $totalPenerimaanQuery
            ->join('transaksi_penerimaans', 'penerimaans.id', '=', 'transaksi_penerimaans.penerimaan_id')
            ->sum('transaksi_penerimaans.total_biaya');
        $totalPenyetoran = (float) $penyetorans->sum('jumlah');
        $totalPengembalian = (float) $totalPengembalianQuery->get()->sum(function ($p) {
            return (float) $p->jumlah;
        });

        $selectedUnitBludName = null;
        if ($isDinkes && !empty($selectedUnitBludId)) {
            $selectedUnitBludName = optional(UnitBlud::find($selectedUnitBludId))->nama;
        }

        return [
            'user' => $user,
            'tahun' => $tahun,
            'isDinkes' => $isDinkes,
            'bulanList' => self::BULAN_LIST,
            'unitBluds' => $isDinkes ? UnitBlud::orderBy('nama')->get() : collect(),
            'selectedPeriode' => $selectedPeriode,
            'selectedUnitBludId' => $selectedUnitBludId,
            'selectedUnitBludName' => $selectedUnitBludName,
            'penerimaans' => $penerimaans,
            'penyetorans' => $penyetorans,
            'totalPenerimaan' => $totalPenerimaan,
            'totalPenyetoran' => $totalPenyetoran,
            'totalPengembalian' => $totalPengembalian,
            'selisih' => $totalPenerimaan - $totalPenyetoran,
            'selisih2' => $totalPenyetoran - $totalPengembalian,
            'tanggalCetak' => now()->format('d-m-Y H:i'),
        ];
    }

    public function bkuPenerimaan(Request $request)
    {
        abort_unless($this->canViewBkuPenerimaan(auth()->user()), 403);

        return view('bku-penerimaan', $this->buildBkuPenerimaanData($request));
    }

    public function index(Request $request)
    {
        return view('buku-penerimaan-penyetoran', $this->buildBkuPenerimaanData($request));
    }

    public function pdf(Request $request)
    {
        $data = $this->buildBkuPenerimaanData($request);
        $pdf = Pdf::loadView('pdf.buku-penerimaan-penyetoran', $data)->setPaper('a4', 'landscape');
        $filename = 'BKU-' . ($data['selectedUnitBludName'] ?: 'Semua-BLUD') . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }
}