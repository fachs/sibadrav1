<?php

namespace App\Http\Controllers;

use App\Models\Rekanan;
use App\Models\UnitBlud;
use Illuminate\Http\Request;

class RekananController extends Controller
{
    public function store(Request $request)
    {
        PpdLsController::ensureSchema();

        if (!auth()->user()->hasAnyRole(['PPTK', 'Pejabat Keuangan'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            return back()->withErrors(['Akses ditolak: Hanya PPTK atau Pejabat Keuangan yang dapat menambah rekanan.']);
        }

        $unitId = $this->resolveUnitId($request);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:100'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:50'],
        ], [
            'nama.required' => 'Nama rekanan wajib diisi.',
        ]);

        $rekanan = Rekanan::create([
            'unit_blud_id' => $unitId,
            'nama' => trim($validated['nama']),
            'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
            'nama_bank' => filled($validated['nama_bank'] ?? null) ? trim($validated['nama_bank']) : null,
            'nomor_rekening' => filled($validated['nomor_rekening'] ?? null) ? trim($validated['nomor_rekening']) : null,
            'alamat' => filled($validated['alamat'] ?? null) ? trim($validated['alamat']) : null,
            'telepon' => filled($validated['telepon'] ?? null) ? trim($validated['telepon']) : null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'rekanan' => [
                    'id' => $rekanan->id,
                    'nama' => $rekanan->nama,
                    'npwp' => $rekanan->npwp ?? '',
                    'nama_bank' => $rekanan->nama_bank ?? '',
                    'nomor_rekening' => $rekanan->nomor_rekening ?? '',
                    'alamat' => $rekanan->alamat ?? '',
                    'telepon' => $rekanan->telepon ?? '',
                ],
                'message' => 'Rekanan berhasil ditambahkan.',
            ]);
        }

        return back()->with('success', 'Rekanan berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        PpdLsController::ensureSchema();

        if (!auth()->user()->hasAnyRole(['PPTK', 'Pejabat Keuangan'])) {
            return back()->withErrors(['Akses ditolak: Hanya PPTK atau Pejabat Keuangan yang dapat mengubah rekanan.']);
        }

        $unitId = $this->resolveUnitId($request);
        $rekanan = Rekanan::where('unit_blud_id', $unitId)->findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:100'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:50'],
        ]);

        $rekanan->update([
            'nama' => trim($validated['nama']),
            'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
            'nama_bank' => filled($validated['nama_bank'] ?? null) ? trim($validated['nama_bank']) : null,
            'nomor_rekening' => filled($validated['nomor_rekening'] ?? null) ? trim($validated['nomor_rekening']) : null,
            'alamat' => filled($validated['alamat'] ?? null) ? trim($validated['alamat']) : null,
            'telepon' => filled($validated['telepon'] ?? null) ? trim($validated['telepon']) : null,
        ]);

        return back()->with('success', 'Data rekanan berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        PpdLsController::ensureSchema();

        if (!auth()->user()->hasAnyRole(['PPTK', 'Pejabat Keuangan'])) {
            return back()->withErrors(['Akses ditolak: Hanya PPTK atau Pejabat Keuangan yang dapat menghapus rekanan.']);
        }

        $unitId = $this->resolveUnitId($request);
        $rekanan = Rekanan::where('unit_blud_id', $unitId)->findOrFail($id);
        $rekanan->delete();

        return back()->with('success', 'Rekanan berhasil dihapus.');
    }

    private function resolveUnitId(Request $request): int
    {
        $user = auth()->user();
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        if (!$unitBlud && ($user->isDinasKesehatan() || $user->hasRole('Superuser')) && $request->filled('unit_blud_id')) {
            $unitBlud = UnitBlud::find($request->input('unit_blud_id'));
        }

        if (!$unitBlud) {
            abort(422, 'Unit BLUD tidak ditemukan berdasarkan UPT user.');
        }

        return (int) $unitBlud->id;
    }
}
