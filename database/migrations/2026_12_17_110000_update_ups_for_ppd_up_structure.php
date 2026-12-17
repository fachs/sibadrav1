<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

    public function down(): void
    {
        if (Schema::hasTable('ups')) {
            Schema::table('ups', function (Blueprint $table) {
                foreach (['jenis_pengajuan', 'uraian', 'rekening_asal_id', 'rekening_tujuan_id', 'tanggal_sppd', 'tanggal_opd', 'tanggal_spd', 'keterangan'] as $col) {
                    if (Schema::hasColumn('ups', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
