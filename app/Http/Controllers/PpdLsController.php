<?php

namespace App\Http\Controllers;

use App\Models\OpdLs;
use App\Models\PenetapanUp;
use App\Models\PpdLs;
use App\Models\Rekanan;
use App\Models\UnitBlud;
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

class PpdLsController extends Controller
{
    public const TAX_RATES = [
        'ppn' => ['label' => 'PPN (11%)', 'rate' => 0.11],
        'pph21' => ['label' => 'PPh 21 (5%)', 'rate' => 0.05],
        'pph23' => ['label' => 'PPh 23 (2%)', 'rate' => 0.02],
        'pajak_daerah' => ['label' => 'Pajak Daerah (10%)', 'rate' => 0.10],
        'pph22' => ['label' => 'PPh 22 (1.5%)', 'rate' => 0.015],
    ];

    public function index()
    {
        return redirect()->route('pencairan-ls.index', ['tab' => 'ppd']);
    }

    public function store(Request $request)
    {
        return $this->persist($request);
    }

    public function update(Request $request, $id)
    {
        self::ensureSchema();

        $ppdLs = PpdLs::where('tahun_anggaran', TahunAnggaran::selected($request))->findOrFail($id);

        if (OpdLs::where('tahun_anggaran', TahunAnggaran::selected($request))->where('ppd_ls_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat diubah karena sudah diverifikasi ke OPD-LS.']);
        }

        return $this->persist($request, $ppdLs);
    }

    private function persist(Request $request, ?PpdLs $ppdLs = null)
    {
        self::ensureSchema();

        if (!auth()->user()->hasRole('PPTK')) {
            return back()->withErrors(['Akses ditolak: Hanya PPTK yang dapat mengelola pengajuan PPD-LS.']);
        }

        $tahun = TahunAnggaran::selected($request);
        $user = auth()->user();
        $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

        if (!$unitBlud) {
            return back()->withErrors(['unit_blud_id' => 'Unit BLUD tidak ditemukan berdasarkan UPT user.'])->withInput();
        }

        if ($ppdLs && (int) $ppdLs->unit_blud_id !== (int) $unitBlud->id) {
            return back()->withErrors(['Data tidak sesuai Unit BLUD Anda.'])->withInput();
        }

        $request->merge([
            'jumlah' => RekeningBludOptions::normalizeMoney($request->input('jumlah')),
            'nomor' => filled($request->input('nomor')) ? trim((string) $request->input('nomor')) : null,
            'rekanan_id' => filled($request->input('rekanan_id')) ? (int) $request->input('rekanan_id') : null,
            'rencana_kebutuhan_id' => filled($request->input('rencana_kebutuhan_id')) ? (int) $request->input('rencana_kebutuhan_id') : null,
        ]);

        $validated = $request->validate([
            'rekanan_id' => [
                'required',
                'integer',
                Rule::exists('rekanans', 'id')->where('unit_blud_id', $unitBlud->id)->whereNull('deleted_at'),
            ],
            'mode_rekening' => ['required', Rule::in(['kode_rekening', 'rincian_rba'])],
            'kode_rekening' => ['required', 'string', 'max:100'],
            'rencana_kebutuhan_id' => ['nullable', 'integer'],
            'tanggal_bayar' => TahunAnggaran::dateRules(),
            'rekening_asal' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'nomor' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('ppd_lss', 'nomor')->ignore($ppdLs?->id)->whereNull('deleted_at'),
            ],
            'uraian' => ['required', 'string', 'max:1000'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'pajak_jenis' => ['nullable', 'array'],
            'pajak_jenis.*' => ['string', Rule::in(array_keys(self::TAX_RATES))],
        ], [
            'rekanan_id.required' => 'Rekanan (Pihak Ketiga) wajib dipilih.',
            'kode_rekening.required' => 'Kode Rekening Belanja wajib dipilih.',
            'tanggal_bayar.required' => 'Tanggal Bayar wajib diisi.',
            'rekening_asal.required' => 'Rekening Sumber Dana wajib dipilih.',
            'jumlah.required' => 'Nominal wajib diisi.',
            'jumlah.gt' => 'Nominal harus lebih besar dari 0.',
            'uraian.required' => 'Uraian wajib diisi.',
        ]);

        $rekanan = Rekanan::where('unit_blud_id', $unitBlud->id)->findOrFail($validated['rekanan_id']);
        [$rekAsalId, $bankAsal, $noRekAsal] = RekeningBludOptions::resolve($validated['rekening_asal'], $unitBlud->id, 'rekening_asal');

        $jumlah = (int) round((float) $validated['jumlah']);
        $selectedTaxes = array_values(array_unique($validated['pajak_jenis'] ?? []));
        $rincianPajak = [];
        $totalPotongan = 0;

        foreach ($selectedTaxes as $key) {
            $meta = self::TAX_RATES[$key];
            $nominalPajak = (int) round($jumlah * $meta['rate']);
            $rincianPajak[] = [
                'kode' => $key,
                'label' => $meta['label'],
                'rate' => $meta['rate'],
                'nominal' => $nominalPajak,
            ];
            $totalPotongan += $nominalPajak;
        }
        $totalPotongan = min($jumlah, $totalPotongan);
        $jumlahAkhir = max(0, $jumlah - $totalPotongan);

        $nomor = $validated['nomor'] ?: $this->generateNomor($unitBlud->id, $validated['tanggal_bayar'], $tahun);

        $bendaharaUser = User::whereRaw('LOWER(upt) = ?', [strtolower(trim((string) $user->upt))])
            ->withRole('Bendahara Pengeluaran')
            ->first();

        $penetapanUp = Schema::hasTable('penetapan_ups')
            ? PenetapanUp::where('unit_blud_id', $unitBlud->id)->where('tahun_anggaran', $tahun)->first()
            : null;

        $namaBendahara = $bendaharaUser ? $bendaharaUser->name : ($unitBlud->b_pengeluaran ?: ($user->name ?? '-'));
        $tanggalBayar = Carbon::parse($validated['tanggal_bayar'])->toDateString();

        $payload = [
            'nomor' => $nomor,
            'unit_blud_id' => $unitBlud->id,
            'rekanan_id' => $rekanan->id,
            'tahun_anggaran' => $tahun,
            'mode_rekening' => $validated['mode_rekening'],
            'rencana_kebutuhan_id' => $validated['mode_rekening'] === 'rincian_rba' ? $validated['rencana_kebutuhan_id'] : null,
            'kode_rekening' => trim((string) $validated['kode_rekening']),
            'uraian' => trim((string) $validated['uraian']),
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
            'rekening_asal_id' => $rekAsalId,
            'bank_asal' => $bankAsal,
            'no_rek' => $noRekAsal,
            'kepada' => $rekanan->nama,
            'npwp' => $rekanan->npwp,
            'bank_tujuan' => $rekanan->nama_bank ?: '-',
            'no_rek_tujuan' => $rekanan->nomor_rekening ?: '-',
            'jumlah' => $jumlah,
            'potongan' => $totalPotongan,
            'rincian_pajak' => $rincianPajak,
            'jumlah_akhir' => $jumlahAkhir,
            'tanggal_bayar' => $tanggalBayar,
            'nama_bendahara' => $namaBendahara,
            'no_sk' => $penetapanUp?->no_sk ?? ($ppdLs?->no_sk ?? '-'),
            'tanggal_sk' => $penetapanUp?->tanggal_sk?->format('Y-m-d') ?? ($ppdLs?->tanggal_sk ?? $tanggalBayar),
        ];

        if ($ppdLs) {
            $ppdLs->update($payload);
        } else {
            PpdLs::create($payload);
        }

        return redirect()->route('pencairan-ls.index', ['tab' => 'ppd'])
            ->with('success', $ppdLs ? 'PPD-LS berhasil diperbarui.' : 'PPD-LS berhasil ditambahkan.');
    }

    public function destroy(Request $request, $id)
    {
        if (!auth()->user()->hasRole('PPTK')) {
            return back()->withErrors(['Akses ditolak: Hanya PPTK yang dapat menghapus PPD-LS.']);
        }

        $ppdLs = PpdLs::where('tahun_anggaran', TahunAnggaran::selected($request))->findOrFail($id);

        if (OpdLs::where('tahun_anggaran', TahunAnggaran::selected($request))->where('ppd_ls_id', $id)->exists()) {
            return back()->withErrors(['Data tidak dapat dihapus karena sudah diverifikasi ke OPD-LS.']);
        }

        $ppdLs->delete();

        return redirect()->route('pencairan-ls.index', ['tab' => 'ppd'])->with('success', 'PPD-LS berhasil dihapus.');
    }

    public function unduhSurat(Request $request, $id)
    {
        $ppdLs = PpdLs::where('tahun_anggaran', TahunAnggaran::selected($request))->with(['unitBlud', 'rekanan'])->findOrFail($id);
        $user = auth()->user();

        $isDinkes = strtolower(trim((string) $user->upt)) === 'dinas kesehatan';

        if (!$isDinkes) {
            $unitBlud = UnitBlud::whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->upt))])->first();

            if (!$unitBlud || (int) $ppdLs->unit_blud_id !== (int) $unitBlud->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengunduh surat ini.');
            }
        }

        $pdf = Pdf::loadView('pdf.ppd-ls', [
            'surat' => $ppdLs,
            'user' => $user,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('PPD-LS-' . $user->upt . '-' . now()->format('Ymd-His') . '.pdf');
    }

    public static function ensureSchema(): void
    {
        if (!Schema::hasTable('rekanans')) {
            Schema::create('rekanans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unit_blud_id')->constrained('unit_bluds')->cascadeOnUpdate()->restrictOnDelete();
                $table->string('nama', 255);
                $table->string('npwp', 100)->nullable();
                $table->string('nama_bank', 100)->nullable();
                $table->string('nomor_rekening', 100)->nullable();
                $table->text('alamat')->nullable();
                $table->string('telepon', 50)->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('unit_blud_id');
            });
        }

        if (Schema::hasTable('ppd_lss')) {
            Schema::table('ppd_lss', function (Blueprint $table) {
                if (!Schema::hasColumn('ppd_lss', 'rekanan_id')) {
                    $table->unsignedBigInteger('rekanan_id')->nullable();
                }
                if (!Schema::hasColumn('ppd_lss', 'mode_rekening')) {
                    $table->string('mode_rekening', 30)->default('kode_rekening');
                }
                if (!Schema::hasColumn('ppd_lss', 'rencana_kebutuhan_id')) {
                    $table->unsignedBigInteger('rencana_kebutuhan_id')->nullable();
                }
                if (!Schema::hasColumn('ppd_lss', 'rekening_asal_id')) {
                    $table->unsignedBigInteger('rekening_asal_id')->nullable();
                }
                if (!Schema::hasColumn('ppd_lss', 'tanggal_bayar')) {
                    $table->date('tanggal_bayar')->nullable();
                }
                if (!Schema::hasColumn('ppd_lss', 'keterangan')) {
                    $table->text('keterangan')->nullable();
                }
                if (!Schema::hasColumn('ppd_lss', 'rincian_pajak')) {
                    $table->text('rincian_pajak')->nullable();
                }
            });
        }

        if (Schema::hasTable('opd_lss') && !Schema::hasColumn('opd_lss', 'tanggal_opd')) {
            Schema::table('opd_lss', fn (Blueprint $table) => $table->date('tanggal_opd')->nullable());
        }

        if (Schema::hasTable('spd_lss') && !Schema::hasColumn('spd_lss', 'tanggal_spd')) {
            Schema::table('spd_lss', fn (Blueprint $table) => $table->date('tanggal_spd')->nullable());
        }

        if (DB::getDriverName() === 'mysql') {
            foreach ([
                'ALTER TABLE `ppd_lss` MODIFY `uraian` TEXT NULL',
                'ALTER TABLE `ppd_lss` MODIFY `nama_bendahara` VARCHAR(255) NULL',
                'ALTER TABLE `ppd_lss` MODIFY `no_rek` VARCHAR(100) NULL',
                'ALTER TABLE `ppd_lss` MODIFY `no_sk` VARCHAR(100) NULL',
                'ALTER TABLE `ppd_lss` MODIFY `tanggal_sk` DATE NULL',
                'ALTER TABLE `ppd_lss` MODIFY `bank_asal` VARCHAR(100) NULL',
                'ALTER TABLE `ppd_lss` MODIFY `kepada` VARCHAR(255) NULL',
                'ALTER TABLE `ppd_lss` MODIFY `bank_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `ppd_lss` MODIFY `no_rek_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `opd_lss` MODIFY `nomor_dba` VARCHAR(100) NULL',
                'ALTER TABLE `opd_lss` MODIFY `tanggal_dba` DATE NULL',
                'ALTER TABLE `opd_lss` MODIFY `bank_asal` VARCHAR(100) NULL',
                'ALTER TABLE `opd_lss` MODIFY `kepada` VARCHAR(255) NULL',
                'ALTER TABLE `opd_lss` MODIFY `no_rek_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `opd_lss` MODIFY `bank_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `spd_lss` MODIFY `nomor_dba` VARCHAR(100) NULL',
                'ALTER TABLE `spd_lss` MODIFY `tanggal_dba` DATE NULL',
                'ALTER TABLE `spd_lss` MODIFY `bank_asal` VARCHAR(100) NULL',
                'ALTER TABLE `spd_lss` MODIFY `kepada` VARCHAR(255) NULL',
                'ALTER TABLE `spd_lss` MODIFY `no_rek_tujuan` VARCHAR(100) NULL',
                'ALTER TABLE `spd_lss` MODIFY `bank_tujuan` VARCHAR(100) NULL',
            ] as $sql) {
                try {
                    DB::statement($sql);
                } catch (\Throwable $e) {
                    // Ignore if already nullable
                }
            }
        }
    }

    private function generateNomor(int $unitId, string $tanggal, int $tahun): string
    {
        $roman = RekeningBludOptions::romanMonth($tanggal);
        $unitCode = '9999' . str_pad((string) $unitId, 8, '0', STR_PAD_LEFT);
        $seq = PpdLs::withTrashed()
            ->where('unit_blud_id', $unitId)
            ->where('tahun_anggaran', $tahun)
            ->count() + 1;

        do {
            $candidate = sprintf('%04d/SPPD-LS/%s/%s/%d', $seq, $roman, $unitCode, $tahun);
            $exists = PpdLs::withTrashed()->where('nomor', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
