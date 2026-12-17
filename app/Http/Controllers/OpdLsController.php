<?php

namespace App\Http\Controllers;

use App\Models\OpdLs;
use App\Models\PpdLs;
use App\Models\SpdLs;
use App\Models\UnitBlud;
use App\Support\RekeningBludOptions;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpdLsController extends Controller
{
    public function index()
    {
        return redirect()->route('pencairan-ls.index', ['tab' => 'opd']);
    }

    public function store(Request $request)
    {
        PpdLsController::ensureSchema();

        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat memproses OPD-LS.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $unitId = $this->resolveUnitBludIdFromUser();

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
            'nomor_dba' => filled($request->input('nomor_dba')) ? trim((string) $request->input('nomor_dba')) : null,
            'tanggal_dba' => filled($request->input('tanggal_dba')) ? $request->input('tanggal_dba') : null,
        ]);

        $validated = $request->validate([
            'ppd_ls_id' => [
                'required',
                'integer',
                Rule::exists('ppd_lss', 'id')->where('unit_blud_id', $unitId)->whereNull('deleted_at'),
            ],
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('opd_lss', 'nomor')->whereNull('deleted_at'),
            ],
            'tanggal_opd' => TahunAnggaran::dateRules(),
            'nomor_dba' => ['nullable', 'string', 'max:100'],
            'tanggal_dba' => ['nullable', 'date', 'after_or_equal:' . $tahun . '-01-01', 'before:' . ($tahun + 1) . '-01-01'],
        ], [
            'tanggal_opd.required' => 'Tanggal OPD wajib diisi.',
        ]);

        $ppdLs = PpdLs::where('tahun_anggaran', $tahun)->findOrFail($validated['ppd_ls_id']);

        if (OpdLs::where('tahun_anggaran', $tahun)->where('ppd_ls_id', $ppdLs->id)->exists()) {
            return back()->withErrors(['PPD-LS ini sudah diproses menjadi OPD-LS.']);
        }

        $nomor = $validated['nomor'] ?: $this->generateNomor($unitId, $validated['tanggal_opd'], $tahun);

        OpdLs::create([
            'nomor' => $nomor,
            'tanggal_opd' => Carbon::parse($validated['tanggal_opd'])->toDateString(),
            'nomor_dba' => $validated['nomor_dba'],
            'tanggal_dba' => $validated['tanggal_dba'] ? Carbon::parse($validated['tanggal_dba'])->toDateString() : null,
            'ppd_ls_id' => $ppdLs->id,
            'unit_blud_id' => $unitId,
            'tahun_anggaran' => (string) $tahun,
            'bank_asal' => $ppdLs->bank_asal,
            'jumlah' => $ppdLs->jumlah,
            'kepada' => $ppdLs->kepada,
            'npwp' => $ppdLs->npwp,
            'no_rek_tujuan' => $ppdLs->no_rek_tujuan,
            'bank_tujuan' => $ppdLs->bank_tujuan,
            'potongan' => $ppdLs->potongan ?? 0,
            'jumlah_akhir' => $ppdLs->jumlah_akhir ?? $ppdLs->jumlah,
        ]);

        return redirect()->route('pencairan-ls.index', ['tab' => 'opd'])->with('success', 'OPD-LS berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        PpdLsController::ensureSchema();

        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat mengubah OPD-LS.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $unitId = $this->resolveUnitBludIdFromUser();
        $opdLs = OpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);

        if (SpdLs::where('tahun_anggaran', $tahun)->where('opd_ls_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat diubah karena sudah diverifikasi ke SPD-LS.']);
        }

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
            'nomor_dba' => filled($request->input('nomor_dba')) ? trim((string) $request->input('nomor_dba')) : null,
            'tanggal_dba' => filled($request->input('tanggal_dba')) ? $request->input('tanggal_dba') : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('opd_lss', 'nomor')->ignore($opdLs->id)->whereNull('deleted_at'),
            ],
            'tanggal_opd' => TahunAnggaran::dateRules(),
            'nomor_dba' => ['nullable', 'string', 'max:100'],
            'tanggal_dba' => ['nullable', 'date', 'after_or_equal:' . $tahun . '-01-01', 'before:' . ($tahun + 1) . '-01-01'],
        ], [
            'tanggal_opd.required' => 'Tanggal OPD wajib diisi.',
        ]);

        $ppdLs = $opdLs->ppdLs;
        $nomor = $validated['nomor'] ?: ($opdLs->nomor ?: $this->generateNomor($unitId, $validated['tanggal_opd'], $tahun, $opdLs->id));

        $opdLs->update([
            'nomor' => $nomor,
            'tanggal_opd' => Carbon::parse($validated['tanggal_opd'])->toDateString(),
            'nomor_dba' => $validated['nomor_dba'],
            'tanggal_dba' => $validated['tanggal_dba'] ? Carbon::parse($validated['tanggal_dba'])->toDateString() : null,
            'bank_asal' => $ppdLs?->bank_asal ?? $opdLs->bank_asal,
            'jumlah' => $ppdLs?->jumlah ?? $opdLs->jumlah,
            'kepada' => $ppdLs?->kepada ?? $opdLs->kepada,
            'npwp' => $ppdLs?->npwp ?? $opdLs->npwp,
            'no_rek_tujuan' => $ppdLs?->no_rek_tujuan ?? $opdLs->no_rek_tujuan,
            'bank_tujuan' => $ppdLs?->bank_tujuan ?? $opdLs->bank_tujuan,
            'potongan' => $ppdLs?->potongan ?? ($opdLs->potongan ?? 0),
            'jumlah_akhir' => $ppdLs?->jumlah_akhir ?? $opdLs->jumlah_akhir,
        ]);

        return redirect()->route('pencairan-ls.index', ['tab' => 'opd'])->with('success', 'OPD-LS berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat menghapus OPD-LS.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $unitId = $this->resolveUnitBludIdFromUser();
        $opdLs = OpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);

        if (SpdLs::where('tahun_anggaran', $tahun)->where('opd_ls_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat dihapus karena sudah diverifikasi ke SPD-LS.']);
        }

        $opdLs->delete();

        return redirect()->route('pencairan-ls.index', ['tab' => 'opd'])->with('success', 'OPD-LS berhasil dihapus dan dikembalikan ke PPD-LS.');
    }

    public function unduhSurat(Request $request, $id)
    {
        $opdLs = OpdLs::where('tahun_anggaran', TahunAnggaran::selected($request))->with(['unitBlud', 'ppdLs'])->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $opdLs->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $pdf = Pdf::loadView('pdf.opd-ls', [
            'surat' => $opdLs,
            'user' => $user,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('OPD-LS-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf');
    }

    private function resolveUnitBludIdFromUser(): int
    {
        $user = auth()->user();
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        if (!$unitBlud) {
            abort(422, 'Unit BLUD tidak ditemukan berdasarkan UPT user.');
        }

        return (int) $unitBlud->id;
    }

    private function generateNomor(int $unitId, string $tanggalOpd, int $tahun, ?int $ignoreId = null): string
    {
        $roman = RekeningBludOptions::romanMonth($tanggalOpd);
        $unitCode = '9999' . str_pad((string) $unitId, 8, '0', STR_PAD_LEFT);
        $seq = OpdLs::withTrashed()
            ->where('unit_blud_id', $unitId)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/OPD-LS/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = OpdLs::withTrashed()
                ->where('nomor', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
