<?php

namespace App\Http\Controllers;

use App\Models\OpdGu;
use App\Models\PpdGu;
use App\Models\SpdGu;
use App\Models\UnitBlud;
use App\Support\RekeningBludOptions;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpdGuController extends Controller
{
    public function index()
    {
        return redirect()->route('pencairan-gu.index', ['tab' => 'opd']);
    }

    public function store(Request $request)
    {
        PpdGuController::ensureSchema();

        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat memproses OPD-GU.']);
        }

        $tahun = TahunAnggaran::selected();
        $unitId = $this->resolveUnitBludIdFromUser();

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
            'nomor_dba' => filled($request->input('nomor_dba')) ? trim((string) $request->input('nomor_dba')) : null,
            'tanggal_dba' => filled($request->input('tanggal_dba')) ? $request->input('tanggal_dba') : null,
        ]);

        $validated = $request->validate([
            'ppd_gu_id' => [
                'required',
                'integer',
                Rule::exists('ppd_gus', 'id')->where('unit_blud_id', $unitId)->whereNull('deleted_at'),
            ],
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('opd_gus', 'nomor')->whereNull('deleted_at'),
            ],
            'tanggal_opd' => TahunAnggaran::dateRules(),
            'nomor_dba' => ['nullable', 'string', 'max:100'],
            'tanggal_dba' => ['nullable', 'date', 'after_or_equal:' . $tahun . '-01-01', 'before:' . ($tahun + 1) . '-01-01'],
        ], [
            'tanggal_opd.required' => 'Tanggal OPD wajib diisi.',
        ]);

        $ppdGu = PpdGu::where('tahun_anggaran', $tahun)->findOrFail($validated['ppd_gu_id']);

        if (OpdGu::where('tahun_anggaran', $tahun)->where('ppd_gu_id', $ppdGu->id)->exists()) {
            return back()->withErrors(['PPD-GU ini sudah diproses menjadi OPD-GU.']);
        }

        $nomor = $validated['nomor'] ?: $this->generateNomor($unitId, $validated['tanggal_opd'], $tahun);

        OpdGu::create([
            'nomor' => $nomor,
            'tanggal_opd' => Carbon::parse($validated['tanggal_opd'])->toDateString(),
            'nomor_dba' => $validated['nomor_dba'],
            'tanggal_dba' => $validated['tanggal_dba'] ? Carbon::parse($validated['tanggal_dba'])->toDateString() : null,
            'ppd_gu_id' => $ppdGu->id,
            'unit_blud_id' => $unitId,
            'tahun_anggaran' => (string) $tahun,
            'bank_asal' => $ppdGu->bank_asal,
            'jumlah' => $ppdGu->jumlah,
            'kepada' => $ppdGu->kepada,
            'npwp' => $ppdGu->npwp,
            'no_rek_tujuan' => $ppdGu->no_rek_tujuan,
            'bank_tujuan' => $ppdGu->bank_tujuan,
            'potongan' => $ppdGu->potongan ?? 0,
            'jumlah_akhir' => $ppdGu->jumlah_akhir ?? $ppdGu->jumlah,
        ]);

        return redirect()->route('pencairan-gu.index', ['tab' => 'opd'])->with('success', 'OPD-GU berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        PpdGuController::ensureSchema();

        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat mengubah OPD-GU.']);
        }

        $tahun = TahunAnggaran::selected();
        $unitId = $this->resolveUnitBludIdFromUser();
        $opdGu = OpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);

        if (SpdGu::where('tahun_anggaran', $tahun)->where('opd_gu_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat diubah karena sudah diverifikasi ke SPD-GU.']);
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
                Rule::unique('opd_gus', 'nomor')->ignore($opdGu->id)->whereNull('deleted_at'),
            ],
            'tanggal_opd' => TahunAnggaran::dateRules(),
            'nomor_dba' => ['nullable', 'string', 'max:100'],
            'tanggal_dba' => ['nullable', 'date', 'after_or_equal:' . $tahun . '-01-01', 'before:' . ($tahun + 1) . '-01-01'],
        ], [
            'tanggal_opd.required' => 'Tanggal OPD wajib diisi.',
        ]);

        $ppdGu = $opdGu->ppdGu;
        $nomor = $validated['nomor'] ?: ($opdGu->nomor ?: $this->generateNomor($unitId, $validated['tanggal_opd'], $tahun, $opdGu->id));

        $opdGu->update([
            'nomor' => $nomor,
            'tanggal_opd' => Carbon::parse($validated['tanggal_opd'])->toDateString(),
            'nomor_dba' => $validated['nomor_dba'],
            'tanggal_dba' => $validated['tanggal_dba'] ? Carbon::parse($validated['tanggal_dba'])->toDateString() : null,
            'bank_asal' => $ppdGu?->bank_asal ?? $opdGu->bank_asal,
            'jumlah' => $ppdGu?->jumlah ?? $opdGu->jumlah,
            'kepada' => $ppdGu?->kepada ?? $opdGu->kepada,
            'npwp' => $ppdGu?->npwp ?? $opdGu->npwp,
            'no_rek_tujuan' => $ppdGu?->no_rek_tujuan ?? $opdGu->no_rek_tujuan,
            'bank_tujuan' => $ppdGu?->bank_tujuan ?? $opdGu->bank_tujuan,
            'potongan' => $ppdGu?->potongan ?? ($opdGu->potongan ?? 0),
            'jumlah_akhir' => $ppdGu?->jumlah_akhir ?? $opdGu->jumlah_akhir,
        ]);

        return redirect()->route('pencairan-gu.index', ['tab' => 'opd'])->with('success', 'OPD-GU berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasRole('Pejabat Keuangan')) {
            return back()->withErrors(['Akses ditolak: Hanya Pejabat Keuangan yang dapat menghapus OPD-GU.']);
        }

        $tahun = TahunAnggaran::selected();
        $unitId = $this->resolveUnitBludIdFromUser();
        $opdGu = OpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);

        if (SpdGu::where('tahun_anggaran', $tahun)->where('opd_gu_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat dihapus karena sudah diverifikasi ke SPD-GU.']);
        }

        $opdGu->delete();

        return redirect()->route('pencairan-gu.index', ['tab' => 'opd'])->with('success', 'OPD-GU berhasil dihapus dan dikembalikan ke PPD-GU.');
    }

    public function unduhSurat($id)
    {
        $opdGu = OpdGu::where('tahun_anggaran', TahunAnggaran::selected())->with(['unitBlud', 'ppdGu'])->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $opdGu->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $pdf = Pdf::loadView('pdf.opd-gu', [
            'surat' => $opdGu,
            'user' => $user,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('OPD-GU-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf');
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
        $seq = OpdGu::withTrashed()
            ->where('unit_blud_id', $unitId)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/OPD-GU/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = OpdGu::withTrashed()
                ->where('nomor', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
