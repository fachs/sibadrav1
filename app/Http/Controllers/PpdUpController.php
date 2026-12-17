<?php

namespace App\Http\Controllers;

use App\Models\PenetapanUp;
use App\Models\RekeningBlud;
use App\Models\UnitBlud;
use App\Models\Up;
use App\Support\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PpdUpController extends Controller
{
    public function index()
    {
        self::ensureSchema();

        $user = auth()->user();
        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        $query = Up::where('tahun_anggaran', TahunAnggaran::selected())->with('unitBlud')->orderByDesc('id');

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('unit_blud_id', $unitBlud->id);
            }
        }

        $ppdUps = $query->get();

        return view('ppd-up', compact('ppdUps'));
    }

    public function store(Request $request)
    {
        self::ensureSchema();

        if (!auth()->user()->hasRole('Bendahara Pengeluaran')) {
            return back()->withErrors(['Akses ditolak: Hanya Bendahara Pengeluaran yang dapat membuat pengajuan PPD UP.']);
        }

        return $this->persist($request, null);
    }

    public function update(Request $request, $id)
    {
        self::ensureSchema();

        if (!auth()->user()->hasRole('Bendahara Pengeluaran')) {
            return back()->withErrors(['Akses ditolak: Hanya Bendahara Pengeluaran yang dapat mengubah PPD UP.']);
        }

        $ppdUp = Up::where('tahun_anggaran', TahunAnggaran::selected())->findOrFail($id);

        if ($ppdUp->no_opd) {
            return back()->withErrors(['Data tidak dapat diubah karena sudah diverifikasi ke OPD UP.']);
        }

        return $this->persist($request, $ppdUp);
    }

    private function persist(Request $request, ?Up $ppdUp)
    {
        $tahun = TahunAnggaran::selected();
        $user = auth()->user();
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        if (!$unitBlud) {
            return back()->withErrors([
                'unit_blud_id' => 'Unit BLUD tidak ditemukan berdasarkan UPT user.',
            ])->withInput();
        }

        if ($ppdUp && (int) $ppdUp->unit_blud_id !== (int) $unitBlud->id) {
            return back()->withErrors(['Data tidak sesuai unit BLUD Anda.'])->withInput();
        }

        $request->merge([
            'jumlah' => $this->normalizeMoney($request->input('jumlah')),
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
        ]);

        $validated = $request->validate([
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('ups', 'nomor')->ignore($ppdUp?->id)->whereNull('deleted_at'),
            ],
            'uraian' => ['required', 'string', 'max:1000'],
            'rekening_asal' => ['required', 'string', 'max:100'],
            'rekening_tujuan' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'tanggal_sppd' => ['required', 'date', ...TahunAnggaran::dateRules($tahun)],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'uraian.required' => 'Uraian wajib diisi.',
            'rekening_asal.required' => 'Rekening Asal wajib dipilih.',
            'rekening_tujuan.required' => 'Rekening Tujuan wajib dipilih.',
            'jumlah.required' => 'Jumlah UP wajib diisi.',
            'jumlah.gt' => 'Jumlah UP harus lebih besar dari 0.',
            'tanggal_sppd.required' => 'Tanggal SPPD wajib diisi.',
        ]);

        [$rekAsalId, $bankAsal, $noRekAsal] = $this->resolveRekening($validated['rekening_asal'], $unitBlud->id, 'rekening_asal');
        [$rekTujuanId, $bankTujuan, $noRekTujuan] = $this->resolveRekening($validated['rekening_tujuan'], $unitBlud->id, 'rekening_tujuan');

        $nomor = $validated['nomor'] ?: $this->generateNomor($unitBlud, $validated['tanggal_sppd'], $tahun);

        $bendaharaUser = \App\Models\User::whereRaw('LOWER(upt) = ?', [strtolower(trim((string) $user->upt))])
            ->withRole('Bendahara Pengeluaran')
            ->first();

        $penetapanUp = Schema::hasTable('penetapan_ups')
            ? PenetapanUp::where('unit_blud_id', $unitBlud->id)->where('tahun_anggaran', $tahun)->first()
            : null;

        $namaBendahara = $bendaharaUser ? $bendaharaUser->name : ($user->name ?? '-');
        $tanggalSppd = Carbon::parse($validated['tanggal_sppd'])->toDateString();

        $payload = [
            'jenis_pengajuan' => 'UP',
            'nomor' => $nomor,
            'uraian' => trim((string) $validated['uraian']),
            'peruntukkan' => trim((string) $validated['uraian']),
            'rekening_asal_id' => $rekAsalId,
            'bank_asal' => $bankAsal,
            'no_rek' => $noRekAsal,
            'rekening_tujuan_id' => $rekTujuanId,
            'bank_tujuan' => $bankTujuan,
            'no_rek_tujuan' => $noRekTujuan,
            'jumlah' => (int) round((float) $validated['jumlah']),
            'potongan' => 0,
            'tanggal_sppd' => $tanggalSppd,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
            'kepada' => 'Bendahara Pengeluaran BLUD - ' . $namaBendahara,
            'nama_bendahara' => $namaBendahara,
            'no_sk' => $penetapanUp?->no_sk ?? ($ppdUp?->no_sk ?? '-'),
            'tanggal_sk' => $penetapanUp?->tanggal_sk?->format('Y-m-d') ?? ($ppdUp?->tanggal_sk ?? $tanggalSppd),
            'unit_blud_id' => $unitBlud->id,
            'tahun_anggaran' => $tahun,
        ];

        if ($ppdUp) {
            $ppdUp->update($payload);
        } else {
            Up::create($payload);
        }

        return redirect()->route('pencairan-up.index', ['tab' => 'ppd'])
            ->with('success', $ppdUp ? 'Pengajuan UP berhasil diperbarui.' : 'Pengajuan UP berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        self::ensureSchema();

        if (!auth()->user()->hasRole('Bendahara Pengeluaran')) {
            return back()->withErrors(['Akses ditolak: Hanya Bendahara Pengeluaran yang dapat menghapus PPD UP.']);
        }

        $ppdUp = Up::where('tahun_anggaran', TahunAnggaran::selected())->findOrFail($id);

        if ($ppdUp->no_opd) {
            return back()->withErrors(['Data tidak dapat dihapus karena sudah diverifikasi ke OPD UP.']);
        }

        $ppdUp->delete();

        return redirect()->route('pencairan-up.index', ['tab' => 'ppd'])->with('success', 'PPD-UP berhasil dihapus.');
    }

    public function unduhSurat($id)
    {
        self::ensureSchema();

        $ppdUp = Up::where('tahun_anggaran', TahunAnggaran::selected())->with('unitBlud')->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $ppdUp->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $data = [
            'surat' => $ppdUp,
            'user' => $user,
        ];

        $pdf = Pdf::loadView('pdf.ppd-up', $data)->setPaper('a4', 'portrait');
        $filename = 'PPD-UP-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    public static function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        if (Schema::hasTable('ups')) {
            Schema::table('ups', function (Blueprint $table) {
                if (!Schema::hasColumn('ups', 'jenis_pengajuan')) {
                    $table->string('jenis_pengajuan', 20)->default('UP')->after('id');
                }
                if (!Schema::hasColumn('ups', 'uraian')) {
                    $table->text('uraian')->nullable()->after('nomor');
                }
                if (!Schema::hasColumn('ups', 'rekening_asal_id')) {
                    $table->unsignedBigInteger('rekening_asal_id')->nullable()->after('no_rek');
                }
                if (!Schema::hasColumn('ups', 'rekening_tujuan_id')) {
                    $table->unsignedBigInteger('rekening_tujuan_id')->nullable()->after('no_rek_tujuan');
                }
                if (!Schema::hasColumn('ups', 'tanggal_sppd')) {
                    $table->date('tanggal_sppd')->nullable()->after('tanggal_sk');
                }
                if (!Schema::hasColumn('ups', 'tanggal_opd')) {
                    $table->date('tanggal_opd')->nullable()->after('tanggal_sppd');
                }
                if (!Schema::hasColumn('ups', 'tanggal_spd')) {
                    $table->date('tanggal_spd')->nullable()->after('tanggal_opd');
                }
                if (!Schema::hasColumn('ups', 'keterangan')) {
                    $table->text('keterangan')->nullable()->after('peruntukkan');
                }
            });

            if (DB::getDriverName() === 'mysql') {
                foreach ([
                    'ALTER TABLE `ups` MODIFY `no_rek` VARCHAR(100) NULL',
                    'ALTER TABLE `ups` MODIFY `no_sk` VARCHAR(100) NULL',
                    'ALTER TABLE `ups` MODIFY `tanggal_sk` DATE NULL',
                    'ALTER TABLE `ups` MODIFY `nama_bendahara` VARCHAR(255) NULL',
                ] as $sql) {
                    try {
                        DB::statement($sql);
                    } catch (\Throwable $e) {
                        // Ignore if already nullable
                    }
                }
            }
        }
    }

    private function resolveRekening(string $rawValue, int $unitBludId, string $field): array
    {
        if (str_starts_with($rawValue, 'id:') && Schema::hasTable('rekening_bluds')) {
            $id = (int) substr($rawValue, 3);
            $rek = RekeningBlud::where('unit_blud_id', $unitBludId)->find($id);
            if (!$rek) {
                throw ValidationException::withMessages([$field => 'Rekening tidak ditemukan untuk unit BLUD ini.']);
            }

            return [$rek->id, $rek->jenis . ' — ' . $rek->nama_bank, $rek->nomor_rekening];
        }

        if (str_starts_with($rawValue, 'jenis:')) {
            $jenis = trim(substr($rawValue, 6));
            if (!in_array($jenis, RekeningBlud::JENIS_LIST, true)) {
                throw ValidationException::withMessages([$field => 'Pilihan rekening tidak valid.']);
            }

            return [null, $jenis, '-'];
        }

        throw ValidationException::withMessages([$field => 'Pilih rekening yang valid.']);
    }

    private function generateNomor(UnitBlud $unitBlud, string $tanggalSppd, int $tahun): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $month = Carbon::parse($tanggalSppd)->month;
        $roman = $romans[$month] ?? 'I';
        $unitCode = '9999' . str_pad((string) $unitBlud->id, 8, '0', STR_PAD_LEFT);
        $seq = Up::withTrashed()
            ->where('unit_blud_id', $unitBlud->id)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/SPPD-UP/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = Up::withTrashed()->where('nomor', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    private function normalizeMoney($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        $str = preg_replace('/\s+/', '', $str);

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $str)) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif (str_contains($str, ',') && !str_contains($str, '.')) {
            $str = str_replace(',', '.', $str);
        }

        return $str;
    }
}
