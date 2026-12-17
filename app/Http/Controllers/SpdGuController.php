<?php

namespace App\Http\Controllers;

use App\Models\OpdGu;
use App\Models\SpdGu;
use App\Models\UnitBlud;
use App\Support\RekeningBludOptions;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpdGuController extends Controller
{
    public function index()
    {
        return redirect()->route('pencairan-gu.index', ['tab' => 'spd']);
    }

    public function store(Request $request)
    {
        PpdGuController::ensureSchema();

        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat memproses SPD-GU.']);
        }

        $tahun = TahunAnggaran::selected();
        $unitId = $this->resolveUnitBludIdFromUser();

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'opd_gu_id' => [
                'required',
                'integer',
                Rule::exists('opd_gus', 'id')->where('unit_blud_id', $unitId)->whereNull('deleted_at'),
            ],
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('spd_gus', 'nomor')->whereNull('deleted_at'),
            ],
            'tanggal_spd' => TahunAnggaran::dateRules(),
        ], [
            'tanggal_spd.required' => 'Tanggal SPD wajib diisi.',
        ]);

        $opdGu = OpdGu::where('tahun_anggaran', $tahun)->findOrFail($validated['opd_gu_id']);

        if (SpdGu::where('tahun_anggaran', $tahun)->where('opd_gu_id', $opdGu->id)->exists()) {
            return back()->withErrors(['OPD-GU ini sudah dicairkan menjadi SPD-GU.']);
        }

        $nomor = $validated['nomor'] ?: $this->generateNomor($unitId, $validated['tanggal_spd'], $tahun);

        SpdGu::create([
            'nomor' => $nomor,
            'tanggal_spd' => Carbon::parse($validated['tanggal_spd'])->toDateString(),
            'opd_gu_id' => $opdGu->id,
            'unit_blud_id' => $unitId,
            'tahun_anggaran' => (string) $tahun,
            'nomor_dba' => $opdGu->nomor_dba,
            'tanggal_dba' => $opdGu->tanggal_dba,
            'bank_asal' => $opdGu->bank_asal,
            'kepada' => $opdGu->kepada,
            'npwp' => $opdGu->npwp,
            'no_rek_tujuan' => $opdGu->no_rek_tujuan,
            'bank_tujuan' => $opdGu->bank_tujuan,
            'jumlah' => $opdGu->jumlah,
            'potongan' => $opdGu->potongan ?? 0,
            'jumlah_akhir' => $opdGu->jumlah_akhir ?? $opdGu->jumlah,
        ]);

        return redirect()->route('pencairan-gu.index', ['tab' => 'spd'])->with('success', 'SPD-GU berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        PpdGuController::ensureSchema();

        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat mengubah SPD-GU.']);
        }

        $tahun = TahunAnggaran::selected();
        $unitId = $this->resolveUnitBludIdFromUser();
        $spdGu = SpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);

        $request->merge([
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('spd_gus', 'nomor')->ignore($spdGu->id)->whereNull('deleted_at'),
            ],
            'tanggal_spd' => TahunAnggaran::dateRules(),
        ], [
            'tanggal_spd.required' => 'Tanggal SPD wajib diisi.',
        ]);

        $opdGu = $spdGu->opdGu;
        $nomor = $validated['nomor'] ?: ($spdGu->nomor ?: $this->generateNomor($unitId, $validated['tanggal_spd'], $tahun, $spdGu->id));

        $spdGu->update([
            'nomor' => $nomor,
            'tanggal_spd' => Carbon::parse($validated['tanggal_spd'])->toDateString(),
            'nomor_dba' => $opdGu?->nomor_dba ?? $spdGu->nomor_dba,
            'tanggal_dba' => $opdGu?->tanggal_dba ?? $spdGu->tanggal_dba,
            'bank_asal' => $opdGu?->bank_asal ?? $spdGu->bank_asal,
            'kepada' => $opdGu?->kepada ?? $spdGu->kepada,
            'npwp' => $opdGu?->npwp ?? $spdGu->npwp,
            'no_rek_tujuan' => $opdGu?->no_rek_tujuan ?? $spdGu->no_rek_tujuan,
            'bank_tujuan' => $opdGu?->bank_tujuan ?? $spdGu->bank_tujuan,
            'jumlah' => $opdGu?->jumlah ?? $spdGu->jumlah,
            'potongan' => $opdGu?->potongan ?? ($spdGu->potongan ?? 0),
            'jumlah_akhir' => $opdGu?->jumlah_akhir ?? $spdGu->jumlah_akhir,
        ]);

        return redirect()->route('pencairan-gu.index', ['tab' => 'spd'])->with('success', 'SPD-GU berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasRole('Kepala Puskesmas')) {
            return back()->withErrors(['Akses ditolak: Hanya Kepala Puskesmas yang dapat menghapus SPD-GU.']);
        }

        $tahun = TahunAnggaran::selected();
        $unitId = $this->resolveUnitBludIdFromUser();
        $spdGu = SpdGu::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitId)->findOrFail($id);
        $spdGu->delete();

        return redirect()->route('pencairan-gu.index', ['tab' => 'spd'])->with('success', 'SPD-GU berhasil dihapus dan dikembalikan ke OPD-GU.');
    }

    public function unduhSurat($id)
    {
        $spdGu = SpdGu::where('tahun_anggaran', TahunAnggaran::selected())->with(['unitBlud', 'opdGu'])->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $spdGu->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $pdf = Pdf::loadView('pdf.spd-gu', [
            'surat' => $spdGu,
            'user' => $user,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('SPD-GU-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf');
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
        $seq = SpdGu::withTrashed()
            ->where('unit_blud_id', $unitId)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/SPD-GU/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = SpdGu::withTrashed()
                ->where('nomor', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
