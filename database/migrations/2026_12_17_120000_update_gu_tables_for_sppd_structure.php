<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ppd_gus')) {
            Schema::table('ppd_gus', function (Blueprint $table) {
                if (!Schema::hasColumn('ppd_gus', 'uraian')) {
                    $table->text('uraian')->nullable()->after('nomor');
                }
                if (!Schema::hasColumn('ppd_gus', 'keterangan')) {
                    $table->text('keterangan')->nullable()->after('uraian');
                }
                if (!Schema::hasColumn('ppd_gus', 'rekening_asal_id')) {
                    $table->unsignedBigInteger('rekening_asal_id')->nullable()->after('bank_asal');
                }
                if (!Schema::hasColumn('ppd_gus', 'rekening_tujuan_id')) {
                    $table->unsignedBigInteger('rekening_tujuan_id')->nullable()->after('bank_tujuan');
                }
                if (!Schema::hasColumn('ppd_gus', 'tanggal_sppd')) {
                    $table->date('tanggal_sppd')->nullable()->after('tanggal_sk');
                }
            });
        }

        if (Schema::hasTable('opd_gus')) {
            Schema::table('opd_gus', function (Blueprint $table) {
                if (!Schema::hasColumn('opd_gus', 'tanggal_opd')) {
                    $table->date('tanggal_opd')->nullable()->after('nomor');
                }
            });
        }

        if (Schema::hasTable('spd_gus')) {
            Schema::table('spd_gus', function (Blueprint $table) {
                if (!Schema::hasColumn('spd_gus', 'tanggal_spd')) {
                    $table->date('tanggal_spd')->nullable()->after('nomor');
                }
            });
        }

        if (Schema::hasTable('opd_gus')) {
            Schema::table('opd_gus', function (Blueprint $table) {
                $table->string('nomor_dba', 100)->nullable()->change();
                $table->date('tanggal_dba')->nullable()->change();
                $table->string('bank_asal', 100)->nullable()->change();
                $table->string('kepada', 255)->nullable()->change();
                $table->string('no_rek_tujuan', 100)->nullable()->change();
                $table->string('bank_tujuan', 100)->nullable()->change();
            });
        }

        if (Schema::hasTable('spd_gus')) {
            Schema::table('spd_gus', function (Blueprint $table) {
                $table->string('nomor_dba', 100)->nullable()->change();
                $table->date('tanggal_dba')->nullable()->change();
                $table->string('bank_asal', 100)->nullable()->change();
                $table->string('kepada', 255)->nullable()->change();
                $table->string('no_rek_tujuan', 100)->nullable()->change();
                $table->string('bank_tujuan', 100)->nullable()->change();
            });
        }

        if (DB::getDriverName() === 'mysql') {
            $alters = [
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
            ];

            foreach ($alters as $sql) {
                try {
                    DB::statement($sql);
                } catch (\Throwable $e) {
                    // Ignore if table or column does not require alter
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ppd_gus')) {
            Schema::table('ppd_gus', function (Blueprint $table) {
                foreach (['uraian', 'keterangan', 'rekening_asal_id', 'rekening_tujuan_id', 'tanggal_sppd'] as $col) {
                    if (Schema::hasColumn('ppd_gus', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        if (Schema::hasTable('opd_gus') && Schema::hasColumn('opd_gus', 'tanggal_opd')) {
            Schema::table('opd_gus', fn (Blueprint $table) => $table->dropColumn('tanggal_opd'));
        }
        if (Schema::hasTable('spd_gus') && Schema::hasColumn('spd_gus', 'tanggal_spd')) {
            Schema::table('spd_gus', fn (Blueprint $table) => $table->dropColumn('tanggal_spd'));
        }
    }
};
