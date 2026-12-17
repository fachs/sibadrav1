<?php

namespace App\Http\Controllers;

use App\Models\OpdGu;
use App\Models\PenetapanUp;
use App\Models\PpdGu;
use App\Models\UnitBlud;
use App\Models\Up;
use App\Models\User;
use App\Support\RekeningBludOptions;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PpdGuController extends Controller
{
    public function index()
    {
        return redirect()->route('pencairan-gu.index', ['tab' => 'ppd']);
    }

    public function store(Request $request)
    {
        return $this->persist($request);
    }

    public function update(Request $request, $id)
    {
        $ppdGu = PpdGu::where('tahun_anggaran', TahunAnggaran::selected())->findOrFail($id);

        if (OpdGu::where('tahun_anggaran', TahunAnggaran::selected())->where('ppd_gu_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat diubah karena sudah diverifikasi ke OPD-GU.']);
        }

        return $this->persist($request, $ppdGu);
    }

    private function persist(Request $request, ?PpdGu $ppdGu = null)
    {
        self::ensureSchema();

        if (!auth()->user()->hasRole('Bendahara Pengeluaran')) {
            return back()->withErrors(['Akses ditolak: Hanya Bendahara Pengeluaran yang dapat mengelola pengajuan PPD-GU.']);
        }

        $tahun = TahunAnggaran::selected();
        $user = auth()->user();
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        if (!$unitBlud) {
            return back()->withErrors([
                'unit_blud_id' => 'Unit BLUD tidak ditemukan berdasarkan UPT user.',
            ])->withInput();
        }

        if ($ppdGu && (int) $ppdGu->unit_blud_id !== (int) $unitBlud->id) {
            return back()->withErrors(['Data tidak sesuai unit BLUD Anda.'])->withInput();
        }

        $request->merge([
            'jumlah' => RekeningBludOptions::normalizeMoney($request->input('jumlah')),
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('ppd_gus', 'nomor')->ignore($ppdGu?->id)->whereNull('deleted_at'),
            ],
            'uraian' => ['required', 'string', 'max:1000'],
            'rekening_asal' => ['required', 'string', 'max:100'],
            'rekening_tujuan' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'tanggal_sppd' => TahunAnggaran::dateRules(),
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'uraian.required' => 'Uraian wajib diisi.',
            'rekening_asal.required' => 'Rekening Asal wajib dipilih.',
            'rekening_tujuan.required' => 'Rekening Tujuan wajib dipilih.',
            'jumlah.required' => 'Jumlah GU wajib diisi.',
            'jumlah.gt' => 'Jumlah GU harus lebih besar dari 0.',
            'tanggal_sppd.required' => 'Tanggal SPPD wajib diisi.',
        ]);

        $nilaiUp = (int) Up::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitBlud->id)->sum('jumlah');
        if ($nilaiUp <= 0 && Schema::hasTable('penetapan_ups')) {
            $nilaiUp = (int) (PenetapanUp::where('tahun_anggaran', $tahun)->where('unit_blud_id', $unitBlud->id)->value('besaran_up') ?? 0);
        }

        $jumlah = (int) round((float) $validated['jumlah']);
        if ($nilaiUp > 0 && $jumlah > $nilaiUp) {
            return back()->withErrors([
                'jumlah' => 'Jumlah pengajuan GU melebihi batas nilai UP (Rp ' . number_format($nilaiUp, 0, ',', '.') . ').',
            ])->withInput();
        }

        [$rekAsalId, $bankAsal, $noRekAsal] = RekeningBludOptions::resolve($validated['rekening_asal'], $unitBlud->id, 'rekening_asal');
        [$rekTujuanId, $bankTujuan, $noRekTujuan] = RekeningBludOptions::resolve($validated['rekening_tujuan'], $unitBlud->id, 'rekening_tujuan');

        $nomor = $validated['nomor'] ?: $this->generateNomor($unitBlud, $validated['tanggal_sppd'], $tahun);

        $bendaharaUser = User::whereRaw('LOWER(upt) = ?', [strtolower(trim((string) $user->upt))])
            ->withRole('Bendahara Pengeluaran')
            ->first();

        $penetapanUp = Schema::hasTable('penetapan_ups')
            ? PenetapanUp::where('unit_blud_id', $unitBlud->id)->where('tahun_anggaran', $tahun)->first()
            : null;

        $namaBendahara = $bendaharaUser ? $bendaharaUser->name : ($unitBlud->b_pengeluaran ?: ($user->name ?? '-'));
        $tanggalSppd = Carbon::parse($validated['tanggal_sppd'])->toDateString();

        $payload = [
            'nomor' => $nomor,
            'uraian' => trim((string) $validated['uraian']),
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
            'rekening_asal_id' => $rekAsalId,
            'bank_asal' => $bankAsal,
            'no_rek' => $noRekAsal,
            'rekening_tujuan_id' => $rekTujuanId,
            'bank_tujuan' => $bankTujuan,
            'no_rek_tujuan' => $noRekTujuan,
            'jumlah' => $jumlah,
            'potongan' => 0,
            'jumlah_akhir' => $jumlah,
            'tanggal_sppd' => $tanggalSppd,
            'kepada' => 'Bendahara Pengeluaran BLUD - ' . $namaBendahara,
            'nama_bendahara' => $namaBendahara,
            'no_sk' => $penetapanUp?->no_sk ?? ($ppdGu?->no_sk ?? '-'),
            'tanggal_sk' => $penetapanUp?->tanggal_sk?->format('Y-m-d') ?? ($ppdGu?->tanggal_sk ?? $tanggalSppd),
            'unit_blud_id' => $unitBlud->id,
            'tahun_anggaran' => $tahun,
        ];

        if ($ppdGu) {
            $ppdGu->update($payload);
        } else {
            PpdGu::create($payload);
        }

        return redirect()->route('pencairan-gu.index', ['tab' => 'ppd'])
            ->with('success', $ppdGu ? 'PPD-GU berhasil diperbarui.' : 'PPD-GU berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasRole('Bendahara Pengeluaran')) {
            return back()->withErrors(['Akses ditolak: Hanya Bendahara Pengeluaran yang dapat menghapus PPD-GU.']);
        }

        $ppdGu = PpdGu::where('tahun_anggaran', TahunAnggaran::selected())->findOrFail($id);

        if (OpdGu::where('tahun_anggaran', TahunAnggaran::selected())->where('ppd_gu_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat dihapus karena sudah diverifikasi ke OPD-GU.']);
        }

        $ppdGu->delete();

        return redirect()->route('pencairan-gu.index', ['tab' => 'ppd'])->with('success', 'PPD-GU berhasil dihapus.');
    }

    public function unduhSurat($id)
    {
        $ppdGu = PpdGu::where('tahun_anggaran', TahunAnggaran::selected())->with('unitBlud')->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $ppdGu->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $pdf = Pdf::loadView('pdf.ppd-gu', [
            'surat' => $ppdGu,
            'user' => $user,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('PPD-GU-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf');
    }

    public static function ensureSchema(): void
    {
        if (Schema::hasTable('ppd_gus')) {
            Schema::table('ppd_gus', function (Blueprint $table) {
                if (!Schema::hasColumn('ppd_gus', 'uraian')) {
                    $table->text('uraian')->nullable();
                }
                if (!Schema::hasColumn('ppd_gus', 'keterangan')) {
                    $table->text('keterangan')->nullable();
                }
                if (!Schema::hasColumn('ppd_gus', 'rekening_asal_id')) {
                    $table->unsignedBigInteger('rekening_asal_id')->nullable();
                }
                if (!Schema::hasColumn('ppd_gus', 'rekening_tujuan_id')) {
                    $table->unsignedBigInteger('rekening_tujuan_id')->nullable();
                }
                if (!Schema::hasColumn('ppd_gus', 'tanggal_sppd')) {
                    $table->date('tanggal_sppd')->nullable();
                }
            });
        }

        if (Schema::hasTable('opd_gus') && !Schema::hasColumn('opd_gus', 'tanggal_opd')) {
            Schema::table('opd_gus', fn (Blueprint $table) => $table->date('tanggal_opd')->nullable());
        }

        if (Schema::hasTable('spd_gus') && !Schema::hasColumn('spd_gus', 'tanggal_spd')) {
            Schema::table('spd_gus', fn (Blueprint $table) => $table->date('tanggal_spd')->nullable());
        }

        if (DB::getDriverName() === 'mysql') {
            foreach ([
                'ALTER TABLE `ppd_gus` MODIFY `nama_bendahara` VARCHAR(255) NULL',
                'ALTER TABLE `ppd_gus` MODIFY `no_rek` VARCHAR(100) NULL',
                'ALTER TABLE `ppd_gus` MODIFY `no_sk` VARCHAR(100) NULL',
                'ALTER TABLE `ppd_gus` MODIFY `tanggal_sk` DATE NULL',
                'ALTER TABLE `opd_gus` MODIFY `nomor_dba` VARCHAR(100) NULL',
                'ALTER TABLE `opd_gus` MODIFY `tanggal_dba` DATE NULL',
                'ALTER TABLE `opd_gus` MODIFY `bank_asal` VARCHAR(100) NULL',
                'ALTER TABLE `opd_gus` MODIFY `kepada` VARCHAR(255) NULL',
                'ALTER TABLE `opd_gus` MODIFY `no_rek_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `opd_gus` MODIFY `bank_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `spd_gus` MODIFY `nomor_dba` VARCHAR(100) NULL',
                'ALTER TABLE `spd_gus` MODIFY `tanggal_dba` DATE NULL',
                'ALTER TABLE `spd_gus` MODIFY `bank_asal` VARCHAR(100) NULL',
                'ALTER TABLE `spd_gus` MODIFY `kepada` VARCHAR(255) NULL',
                'ALTER TABLE `spd_gus` MODIFY `no_rek_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `spd_gus` MODIFY `bank_tujuan` VARCHAR(100) NULL',
            ] as $sql) {
                try {
                    DB::statement($sql);
                } catch (\Throwable $e) {
                    // Ignore if already nullable
                }
            }
        }
    }

    private function generateNomor(UnitBlud $unitBlud, string $tanggalSppd, int $tahun): string
    {
        $roman = RekeningBludOptions::romanMonth($tanggalSppd);
        $unitCode = '9999' . str_pad((string) $unitBlud->id, 8, '0', STR_PAD_LEFT);
        $seq = PpdGu::withTrashed()
            ->where('unit_blud_id', $unitBlud->id)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/SPPD-GU/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = PpdGu::withTrashed()->where('nomor', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
