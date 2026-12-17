<?php

namespace App\Http\Controllers;

use App\Models\UnitBlud;
use App\Models\Up;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpdUpController extends Controller
{
    public function index()
    {
        PpdUpController::ensureSchema();

        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $tahun = TahunAnggaran::selected();

        $spdUpsQuery = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->whereNotNull('no_spd')->orderByDesc('id');
        $opdUpsQuery = Up::where('tahun_anggaran', $tahun)->whereNotNull('no_opd')->orderByDesc('id');

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud) {
                $spdUpsQuery->whereRaw('1 = 0');
                $opdUpsQuery->whereRaw('1 = 0');
            } else {
                $spdUpsQuery->where('unit_blud_id', $unitBlud->id);
                $opdUpsQuery->where('unit_blud_id', $unitBlud->id);
            }
        }

        $spdUps = $spdUpsQuery->get();
        $opdUps = $opdUpsQuery->get();

        return view('spd-up', compact('spdUps', 'opdUps'));
    }

    public function store(Request $request)
    {
        PpdUpController::ensureSchema();

        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat memproses SPD UP.']);
        }

        $tahun = TahunAnggaran::selected();
        $up = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->findOrFail($request->opd_up_id);

        if ($response = $this->guardUnitAccess($up)) {
            return $response;
        }

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable', 'string', 'max:100',
                Rule::unique('ups', 'no_spd')->ignore($up->id)->whereNull('deleted_at'),
            ],
            'tanggal_spd' => ['required', 'date', ...TahunAnggaran::dateRules($tahun)],
            'opd_up_id' => ['required', 'integer', Rule::exists('ups', 'id')->whereNull('deleted_at')],
        ], [
            'tanggal_spd.required' => 'Tanggal SPD wajib diisi.',
        ]);

        $tanggalSpd = Carbon::parse($validated['tanggal_spd'])->toDateString();
        $noSpd = $validated['nomor'] ?: $this->generateNomorSpd($up, $tanggalSpd, $tahun);

        $up->update([
            'no_spd' => $noSpd,
            'tanggal_spd' => $tanggalSpd,
        ]);

        return redirect()->route('pencairan-up.index', ['tab' => 'spd'])->with('success', 'SPD-UP berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        PpdUpController::ensureSchema();

        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat memproses SPD UP.']);
        }

        $tahun = TahunAnggaran::selected();
        $up = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->findOrFail($id);

        if ($response = $this->guardUnitAccess($up)) {
            return $response;
        }

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable', 'string', 'max:100',
                Rule::unique('ups', 'no_spd')->ignore($up->id)->whereNull('deleted_at'),
            ],
            'tanggal_spd' => ['required', 'date', ...TahunAnggaran::dateRules($tahun)],
        ], [
            'tanggal_spd.required' => 'Tanggal SPD wajib diisi.',
        ]);

        $tanggalSpd = Carbon::parse($validated['tanggal_spd'])->toDateString();
        $noSpd = $validated['nomor'] ?: $this->generateNomorSpd($up, $tanggalSpd, $tahun);

        $up->update([
            'no_spd' => $noSpd,
            'tanggal_spd' => $tanggalSpd,
        ]);

        return redirect()->route('pencairan-up.index', ['tab' => 'spd'])->with('success', 'SPD-UP berhasil diperbarui.');
    }

    public function destroy($id)
    {
        PpdUpController::ensureSchema();

        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat memproses SPD UP.']);
        }

        $up = Up::where('tahun_anggaran', TahunAnggaran::selected())->findOrFail($id);

        if ($response = $this->guardUnitAccess($up)) {
            return $response;
        }

        $up->update([
            'no_spd' => null,
            'tanggal_spd' => null,
        ]);

        return redirect()->route('pencairan-up.index', ['tab' => 'spd'])->with('success', 'SPD-UP berhasil dihapus (dikembalikan ke OPD-UP).');
    }

    public function unduhSurat($id)
    {
        PpdUpController::ensureSchema();

        $spdUp = Up::where('tahun_anggaran', TahunAnggaran::selected())->with('unitBlud')->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $spdUp->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $data = [
            'surat' => $spdUp,
            'user' => $user,
        ];

        $pdf = Pdf::loadView('pdf.spd-up', $data)->setPaper('a4', 'portrait');
        $filename = 'SPD-UP-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    private function guardUnitAccess(Up $up)
    {
        $user = auth()->user();
        if (strtolower(trim((string) $user->upt)) === 'dinas kesehatan') {
            return null;
        }

        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();
        if (!$unitBlud || (int) $up->unit_blud_id !== (int) $unitBlud->id) {
            return back()->withErrors(['Data tidak sesuai dengan Unit BLUD Anda.']);
        }

        return null;
    }

    private function generateNomorSpd(Up $up, string $tanggalSpd, int $tahun): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $month = Carbon::parse($tanggalSpd)->month;
        $roman = $romans[$month] ?? 'I';
        $unitCode = '9999' . str_pad((string) $up->unit_blud_id, 8, '0', STR_PAD_LEFT);

        $seq = Up::withTrashed()
            ->where('unit_blud_id', $up->unit_blud_id)
            ->where('tahun_anggaran', $tahun)
            ->whereNotNull('no_spd')
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/SPD-UP/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = Up::withTrashed()->where('no_spd', $candidate)->where('id', '<>', $up->id)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
