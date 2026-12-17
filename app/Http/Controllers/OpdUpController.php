<?php

namespace App\Http\Controllers;

use App\Models\UnitBlud;
use App\Models\Up;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpdUpController extends Controller
{
    public function index()
    {
        PpdUpController::ensureSchema();

        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';
        $tahun = TahunAnggaran::selected();

        $opdUpsQuery = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->whereNotNull('no_opd')->orderByDesc('id');
        $ppdUpsQuery = Up::where('tahun_anggaran', $tahun)->orderByDesc('id');

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud) {
                $opdUpsQuery->whereRaw('1 = 0');
                $ppdUpsQuery->whereRaw('1 = 0');
            } else {
                $opdUpsQuery->where('unit_blud_id', $unitBlud->id);
                $ppdUpsQuery->where('unit_blud_id', $unitBlud->id);
            }
        }

        $opdUps = $opdUpsQuery->get();
        $ppdUps = $ppdUpsQuery->get();

        return view('opd-up', compact('opdUps', 'ppdUps'));
    }

    public function store(Request $request)
    {
        PpdUpController::ensureSchema();

        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat memproses OPD UP.']);
        }

        $tahun = TahunAnggaran::selected();
        $up = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->findOrFail($request->ppd_up_id);

        if ($response = $this->guardUnitAccess($up)) {
            return $response;
        }

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
            'no_dba' => filled($request->input('no_dba')) ? trim((string) $request->input('no_dba')) : null,
            'tanggal_dba' => filled($request->input('tanggal_dba')) ? $request->input('tanggal_dba') : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable', 'string', 'max:100',
                Rule::unique('ups', 'no_opd')->ignore($up->id)->whereNull('deleted_at'),
            ],
            'tanggal_opd' => ['required', 'date', ...TahunAnggaran::dateRules($tahun)],
            'no_dba' => ['nullable', 'string', 'max:100'],
            'tanggal_dba' => ['nullable', 'date'],
            'ppd_up_id' => ['required', 'integer', Rule::exists('ups', 'id')->whereNull('deleted_at')],
        ], [
            'tanggal_opd.required' => 'Tanggal OPD wajib diisi.',
        ]);

        $tanggalOpd = Carbon::parse($validated['tanggal_opd'])->toDateString();
        $noOpd = $validated['nomor'] ?: $this->generateNomorOpd($up, $tanggalOpd, $tahun);

        $up->update([
            'no_opd' => $noOpd,
            'tanggal_opd' => $tanggalOpd,
            'no_dba' => $validated['no_dba'] ?? null,
            'tanggal_dba' => $validated['tanggal_dba'] ?? null,
        ]);

        return redirect()->route('pencairan-up.index', ['tab' => 'opd'])->with('success', 'OPD-UP berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        PpdUpController::ensureSchema();

        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat memproses OPD UP.']);
        }

        $tahun = TahunAnggaran::selected();
        $up = Up::where('tahun_anggaran', $tahun)->with('unitBlud')->findOrFail($id);

        if ($response = $this->guardUnitAccess($up)) {
            return $response;
        }

        if ($up->no_spd) {
            return back()->withErrors(['Data tidak dapat diubah karena sudah diverifikasi ke SPD UP.']);
        }

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
            'no_dba' => filled($request->input('no_dba')) ? trim((string) $request->input('no_dba')) : null,
            'tanggal_dba' => filled($request->input('tanggal_dba')) ? $request->input('tanggal_dba') : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable', 'string', 'max:100',
                Rule::unique('ups', 'no_opd')->ignore($up->id)->whereNull('deleted_at'),
            ],
            'tanggal_opd' => ['required', 'date', ...TahunAnggaran::dateRules($tahun)],
            'no_dba' => ['nullable', 'string', 'max:100'],
            'tanggal_dba' => ['nullable', 'date'],
        ], [
            'tanggal_opd.required' => 'Tanggal OPD wajib diisi.',
        ]);

        $tanggalOpd = Carbon::parse($validated['tanggal_opd'])->toDateString();
        $noOpd = $validated['nomor'] ?: $this->generateNomorOpd($up, $tanggalOpd, $tahun);

        $up->update([
            'no_opd' => $noOpd,
            'tanggal_opd' => $tanggalOpd,
            'no_dba' => $validated['no_dba'] ?? null,
            'tanggal_dba' => $validated['tanggal_dba'] ?? null,
        ]);

        return redirect()->route('pencairan-up.index', ['tab' => 'opd'])->with('success', 'OPD-UP berhasil diperbarui.');
    }

    public function destroy($id)
    {
        PpdUpController::ensureSchema();

        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat memproses OPD UP.']);
        }

        $up = Up::where('tahun_anggaran', TahunAnggaran::selected())->findOrFail($id);

        if ($response = $this->guardUnitAccess($up)) {
            return $response;
        }

        if ($up->no_spd) {
            return back()->withErrors(['Data tidak dapat dihapus karena sudah diverifikasi ke SPD UP.']);
        }

        $up->update([
            'no_opd' => null,
            'tanggal_opd' => null,
            'no_dba' => null,
            'tanggal_dba' => null,
        ]);

        return redirect()->route('pencairan-up.index', ['tab' => 'opd'])->with('success', 'OPD-UP berhasil dihapus (dikembalikan ke PPD-UP).');
    }

    public function unduhSurat($id)
    {
        PpdUpController::ensureSchema();

        $opdUp = Up::where('tahun_anggaran', TahunAnggaran::selected())->with('unitBlud')->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $opdUp->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $data = [
            'surat' => $opdUp,
            'user' => $user,
        ];

        $pdf = Pdf::loadView('pdf.opd-up', $data)->setPaper('a4', 'portrait');
        $filename = 'OPD-UP-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf';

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

    private function generateNomorOpd(Up $up, string $tanggalOpd, int $tahun): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $month = Carbon::parse($tanggalOpd)->month;
        $roman = $romans[$month] ?? 'I';
        $unitCode = '9999' . str_pad((string) $up->unit_blud_id, 8, '0', STR_PAD_LEFT);

        $seq = Up::withTrashed()
            ->where('unit_blud_id', $up->unit_blud_id)
            ->where('tahun_anggaran', $tahun)
            ->whereNotNull('no_opd')
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/OPD-UP/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = Up::withTrashed()->where('no_opd', $candidate)->where('id', '<>', $up->id)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
