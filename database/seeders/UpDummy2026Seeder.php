<?php

namespace Database\Seeders;

use App\Http\Controllers\PpdUpController;
use App\Models\PenetapanUp;
use App\Models\RekeningBlud;
use App\Models\UnitBlud;
use App\Models\Up;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpDummy2026Seeder extends Seeder
{
    public function run(): void
    {
        PpdUpController::ensureSchema();

        $tahun = 2026;
        $unit = UnitBlud::where('nama', 'Puskesmas Limusnunggal')->firstOrFail();
        $unitCode = '9999' . str_pad((string) $unit->id, 8, '0', STR_PAD_LEFT);

        $bendahara = User::whereRaw('LOWER(upt) = ?', [strtolower($unit->nama)])
            ->withRole('Bendahara Pengeluaran')
            ->first();
        $namaBendahara = $bendahara ? $bendahara->name : 'Bendahara Pengeluaran';

        DB::transaction(function () use ($unit, $unitCode, $tahun, $namaBendahara) {
            $rekAsal = RekeningBlud::firstOrCreate(
                [
                    'unit_blud_id' => $unit->id,
                    'jenis' => RekeningBlud::JENIS_BLUD,
                ],
                [
                    'nama_blud' => $unit->nama,
                    'nama_bank' => 'Bank BJB',
                    'nomor_rekening' => '009911223344',
                    'saldo_awal' => 250000000,
                    'saldo' => 250000000,
                ]
            );

            $rekTujuan = RekeningBlud::firstOrCreate(
                [
                    'unit_blud_id' => $unit->id,
                    'jenis' => RekeningBlud::JENIS_PENGELUARAN,
                ],
                [
                    'nama_blud' => $unit->nama,
                    'nama_bank' => 'Bank BJB',
                    'nomor_rekening' => '009955667788',
                    'saldo_awal' => 0,
                    'saldo' => 0,
                ]
            );

            $penetapan = Schema::hasTable('penetapan_ups')
                ? PenetapanUp::firstOrCreate(
                    [
                        'unit_blud_id' => $unit->id,
                        'tahun_anggaran' => $tahun,
                    ],
                    [
                        'metode' => 'pagu',
                        'besaran_up' => 50000000,
                        'no_sk' => '800/01/SK-UP/' . $tahun,
                        'tanggal_sk' => $tahun . '-01-05',
                    ]
                )
                : null;

            $noSk = $penetapan?->no_sk ?? '800/01/SK-UP/' . $tahun;
            $tglSk = $penetapan?->tanggal_sk?->format('Y-m-d') ?? ($tahun . '-01-05');

            $records = [
                [
                    'nomor' => "0001/SPPD-UP/I/{$unitCode}/{$tahun}",
                    'tanggal_sppd' => "{$tahun}-01-12",
                    'no_opd' => "0001/OPD-UP/I/{$unitCode}/{$tahun}",
                    'tanggal_opd' => "{$tahun}-01-13",
                    'no_dba' => "001/DBA-BLUD/{$tahun}",
                    'tanggal_dba' => "{$tahun}-01-13",
                    'no_spd' => "0001/SPD-UP/I/{$unitCode}/{$tahun}",
                    'tanggal_spd' => "{$tahun}-01-14",
                    'uraian' => 'Pengajuan Uang Persediaan (UP) Operasional Pelayanan Puskesmas Triwulan I',
                    'keterangan' => 'Tahap awal operasional BLUD Tahun 2026',
                    'jumlah' => 25000000,
                ],
                [
                    'nomor' => "0002/SPPD-UP/II/{$unitCode}/{$tahun}",
                    'tanggal_sppd' => "{$tahun}-02-04",
                    'no_opd' => "0002/OPD-UP/II/{$unitCode}/{$tahun}",
                    'tanggal_opd' => "{$tahun}-02-05",
                    'no_dba' => "002/DBA-BLUD/{$tahun}",
                    'tanggal_dba' => "{$tahun}-02-05",
                    'no_spd' => "0002/SPD-UP/II/{$unitCode}/{$tahun}",
                    'tanggal_spd' => "{$tahun}-02-06",
                    'uraian' => 'Uang Persediaan Kebutuhan Bahan Habis Pakai Medis dan ATK Pelayanan',
                    'keterangan' => 'Mendukung stok BHP poli umum dan KIA',
                    'jumlah' => 10000000,
                ],
                [
                    'nomor' => "0003/SPPD-UP/III/{$unitCode}/{$tahun}",
                    'tanggal_sppd' => "{$tahun}-03-09",
                    'no_opd' => "0003/OPD-UP/III/{$unitCode}/{$tahun}",
                    'tanggal_opd' => "{$tahun}-03-10",
                    'no_dba' => "003/DBA-BLUD/{$tahun}",
                    'tanggal_dba' => "{$tahun}-03-10",
                    'no_spd' => null,
                    'tanggal_spd' => null,
                    'uraian' => 'Uang Persediaan Biaya Listrik, Air, Internet dan Pemeliharaan Rutin',
                    'keterangan' => 'Sudah otorisasi OPD, menunggu pencairan SPD-UP',
                    'jumlah' => 7500000,
                ],
                [
                    'nomor' => "0004/SPPD-UP/IV/{$unitCode}/{$tahun}",
                    'tanggal_sppd' => "{$tahun}-04-06",
                    'no_opd' => "0004/OPD-UP/IV/{$unitCode}/{$tahun}",
                    'tanggal_opd' => "{$tahun}-04-07",
                    'no_dba' => null,
                    'tanggal_dba' => null,
                    'no_spd' => null,
                    'tanggal_spd' => null,
                    'uraian' => 'Uang Persediaan Operasional Kegiatan Posyandu dan Kunjungan Rumah',
                    'keterangan' => 'Sudah otorisasi OPD tanpa lampiran No DBA',
                    'jumlah' => 5000000,
                ],
                [
                    'nomor' => "0005/SPPD-UP/V/{$unitCode}/{$tahun}",
                    'tanggal_sppd' => "{$tahun}-05-11",
                    'no_opd' => null,
                    'tanggal_opd' => null,
                    'no_dba' => null,
                    'tanggal_dba' => null,
                    'no_spd' => null,
                    'tanggal_spd' => null,
                    'uraian' => 'Uang Persediaan Kebutuhan Kebersihan, Konsumsi Rapat dan Transportasi',
                    'keterangan' => 'Tahap PPD-UP, menunggu otorisasi OPD-UP',
                    'jumlah' => 2500000,
                ],
            ];

            foreach ($records as $row) {
                Up::updateOrCreate(
                    ['nomor' => $row['nomor']],
                    [
                        'jenis_pengajuan' => 'UP',
                        'uraian' => $row['uraian'],
                        'peruntukkan' => $row['uraian'],
                        'keterangan' => $row['keterangan'],
                        'rekening_asal_id' => $rekAsal->id,
                        'bank_asal' => $rekAsal->jenis . ' — ' . $rekAsal->nama_bank,
                        'no_rek' => $rekAsal->nomor_rekening,
                        'rekening_tujuan_id' => $rekTujuan->id,
                        'bank_tujuan' => $rekTujuan->jenis . ' — ' . $rekTujuan->nama_bank,
                        'no_rek_tujuan' => $rekTujuan->nomor_rekening,
                        'jumlah' => $row['jumlah'],
                        'potongan' => 0,
                        'tanggal_sppd' => $row['tanggal_sppd'],
                        'no_opd' => $row['no_opd'],
                        'tanggal_opd' => $row['tanggal_opd'],
                        'no_dba' => $row['no_dba'],
                        'tanggal_dba' => $row['tanggal_dba'],
                        'no_spd' => $row['no_spd'],
                        'tanggal_spd' => $row['tanggal_spd'],
                        'kepada' => 'Bendahara Pengeluaran BLUD - ' . $namaBendahara,
                        'nama_bendahara' => $namaBendahara,
                        'no_sk' => $noSk,
                        'tanggal_sk' => $tglSk,
                        'unit_blud_id' => $unit->id,
                        'tahun_anggaran' => $tahun,
                    ]
                );
            }
        });
    }
}
