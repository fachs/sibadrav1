<?php

namespace App\Http\Controllers;

use App\Models\OpdLs;
use App\Models\SpdLs;
use App\Models\UnitBlud;
use App\Support\RekeningBludOptions;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpdLsController extends Controller
{
    public function index()
    {
        return redirect()->route('pencairan-ls.index', ['tab' => 'spd']);
    }

    public function store(Request $request)
    {
        PpdLsController::ensureSchema();

        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat memproses SPD-LS.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $unitId = $this->resolveUnitBludIdFromUser();

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'opd_ls_id' => [
                'required',
                'integer',
                Rule::exists('opd_lss', 'id')->where('unit_blud_id', $unitId)->whereNull('deleted_at'),
            ],
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('spd_lss', 'nomor')->whereNull('deleted_at'),
            ],
            'tanggal_spd' => TahunAnggaran::dateRules(),
        ], [
            'tanggal_spd.required' => 'Tanggal SPD wajib diisi.',
        ]);

        $opdLs = OpdLs::where('tahun_anggaran', $tahun)->findOrFail($validated['opd_ls_id']);

        if (SpdLs::where('tahun_anggaran', $tahun)->where('opd_ls_id', $opdLs->id)->exists()) {
            return back()->withErrors(['OPD-LS ini sudah dicairkan menjadi SPD-LS.']);
        }

        $nomor = $validated['nomor'] ?: $this->generateNomor($unitId, $validated['tanggal_spd'], $tahun);

        SpdLs::create([
            'nomor' => $nomor,
            'tanggal_spd' => Carbon::parse($validated['tanggal_spd'])->toDateString(),
            'opd_ls_id' => $opdLs->id,
            'unit_blud_id' => $unitId,
            'tahun_anggaran' => (string) $tahun,
            'nomor_dba' => $opdLs->nomor_dba,
            'tanggal_dba' => $opdLs->tanggal_dba,
            'bank_asal' => $opdLs->bank_asal,
            'kepada' => $opdLs->kepada,
            'npwp' => $opdLs->npwp,
            'no_rek_tujuan' => $opdLs->no_rek_tujuan,
            'bank_tujuan' => $opdLs->bank_tujuan,
            'jumlah' => $opdLs->jumlah,
            'potongan' => $opdLs->potongan ?? 0,
            'jumlah_akhir' => $opdLs->jumlah_akhir ?? $opdLs->jumlah,
        ]);

        return redirect()->route('pencairan-ls.index', ['tab' => 'spd'])->with('success', 'SPD-LS berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        PpdLsController::ensureSchema();

        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat mengubah SPD-LS.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $unitId = $this->resolveUnitBludIdFromUser();
        $spdLs = SpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('spd_lss', 'nomor')->ignore($spdLs->id)->whereNull('deleted_at'),
            ],
            'tanggal_spd' => TahunAnggaran::dateRules(),
        ], [
            'tanggal_spd.required' => 'Tanggal SPD wajib diisi.',
        ]);

        $opdLs = $spdLs->opdLs;
        $nomor = $validated['nomor'] ?: ($spdLs->nomor ?: $this->generateNomor($unitId, $validated['tanggal_spd'], $tahun, $spdLs->id));

        $spdLs->update([
            'nomor' => $nomor,
            'tanggal_spd' => Carbon::parse($validated['tanggal_spd'])->toDateString(),
            'nomor_dba' => $opdLs?->nomor_dba ?? $spdLs->nomor_dba,
            'tanggal_dba' => $opdLs?->tanggal_dba ?? $spdLs->tanggal_dba,
            'bank_asal' => $opdLs?->bank_asal ?? $spdLs->bank_asal,
            'kepada' => $opdLs?->kepada ?? $spdLs->kepada,
            'npwp' => $opdLs?->npwp ?? $spdLs->npwp,
            'no_rek_tujuan' => $opdLs?->no_rek_tujuan ?? $spdLs->no_rek_tujuan,
            'bank_tujuan' => $opdLs?->bank_tujuan ?? $spdLs->bank_tujuan,
            'jumlah' => $opdLs?->jumlah ?? $spdLs->jumlah,
            'potongan' => $opdLs?->potongan ?? ($spdLs->potongan ?? 0),
            'jumlah_akhir' => $opdLs?->jumlah_akhir ?? $spdLs->jumlah_akhir,
        ]);

        return redirect()->route('pencairan-ls.index', ['tab' => 'spd'])->with('success', 'SPD-LS berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat menghapus SPD-LS.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $unitId = $this->resolveUnitBludIdFromUser();
        $spdLs = SpdLs::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);
        $spdLs->delete();

        return redirect()->route('pencairan-ls.index', ['tab' => 'spd'])->with('success', 'SPD-LS berhasil dihapus dan dikembalikan ke OPD-LS.');
    }

    public function unduhSurat(Request $request, $id)
    {
        $spdLs = SpdLs::where('tahun_anggaran', TahunAnggaran::selected($request))->with(['unitBlud', 'opdLs'])->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $spdLs->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $pdf = Pdf::loadView('pdf.spd-ls', [
            'surat' => $spdLs,
            'user' => $user,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('SPD-LS-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf');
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

    private function generateNomor(int $unitId, string $tanggalSpd, int $tahun, ?int $ignoreId = null): string
    {
        $roman = RekeningBludOptions::romanMonth($tanggalSpd);
        $unitCode = '9999' . str_pad((string) $unitId, 8, '0', STR_PAD_LEFT);
        $seq = SpdLs::withTrashed()
            ->where('unit_blud_id', $unitId)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/SPD-LS/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = SpdLs::withTrashed()
                ->where('nomor', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
