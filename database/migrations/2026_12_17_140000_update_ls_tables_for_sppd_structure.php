<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
                    $table->unsignedBigInteger('rekanan_id')->nullable()->after('unit_blud_id');
                }
                if (!Schema::hasColumn('ppd_lss', 'mode_rekening')) {
                    $table->string('mode_rekening', 30)->default('kode_rekening')->after('kode_rekening');
                }
                if (!Schema::hasColumn('ppd_lss', 'rencana_kebutuhan_id')) {
                    $table->unsignedBigInteger('rencana_kebutuhan_id')->nullable()->after('mode_rekening');
                }
                if (!Schema::hasColumn('ppd_lss', 'rekening_asal_id')) {
                    $table->unsignedBigInteger('rekening_asal_id')->nullable()->after('bank_asal');
                }
                if (!Schema::hasColumn('ppd_lss', 'tanggal_bayar')) {
                    $table->date('tanggal_bayar')->nullable()->after('tanggal_sk');
                }
                if (!Schema::hasColumn('ppd_lss', 'keterangan')) {
                    $table->text('keterangan')->nullable()->after('uraian');
                }
                if (!Schema::hasColumn('ppd_lss', 'rincian_pajak')) {
                    $table->text('rincian_pajak')->nullable()->after('potongan');
                }
            });

            Schema::table('ppd_lss', function (Blueprint $table) {
                $table->text('uraian')->nullable()->change();
                $table->string('nama_bendahara', 255)->nullable()->change();
                $table->string('no_rek', 100)->nullable()->change();
                $table->string('no_sk', 100)->nullable()->change();
                $table->date('tanggal_sk')->nullable()->change();
                $table->string('bank_asal', 100)->nullable()->change();
                $table->string('kepada', 255)->nullable()->change();
                $table->string('bank_tujuan', 100)->nullable()->change();
                $table->string('no_rek_tujuan', 100)->nullable()->change();
            });
        }

        if (Schema::hasTable('opd_lss')) {
            Schema::table('opd_lss', function (Blueprint $table) {
                if (!Schema::hasColumn('opd_lss', 'tanggal_opd')) {
                    $table->date('tanggal_opd')->nullable()->after('nomor');
                }
                $table->string('nomor_dba', 100)->nullable()->change();
                $table->date('tanggal_dba')->nullable()->change();
                $table->string('bank_asal', 100)->nullable()->change();
                $table->string('kepada', 255)->nullable()->change();
                $table->string('no_rek_tujuan', 100)->nullable()->change();
                $table->string('bank_tujuan', 100)->nullable()->change();
            });
        }

        if (Schema::hasTable('spd_lss')) {
            Schema::table('spd_lss', function (Blueprint $table) {
                if (!Schema::hasColumn('spd_lss', 'tanggal_spd')) {
                    $table->date('tanggal_spd')->nullable()->after('nomor');
                }
                $table->string('nomor_dba', 100)->nullable()->change();
                $table->date('tanggal_dba')->nullable()->change();
                $table->string('bank_asal', 100)->nullable()->change();
                $table->string('kepada', 255)->nullable()->change();
                $table->string('no_rek_tujuan', 100)->nullable()->change();
                $table->string('bank_tujuan', 100)->nullable()->change();
            });
        }

        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement('ALTER TABLE `ppd_lss` MODIFY `jumlah` BIGINT NOT NULL, MODIFY `potongan` BIGINT NOT NULL DEFAULT 0, MODIFY `jumlah_akhir` BIGINT NOT NULL DEFAULT 0');
                DB::statement('ALTER TABLE `opd_lss` MODIFY `jumlah` BIGINT NOT NULL, MODIFY `potongan` BIGINT NOT NULL DEFAULT 0, MODIFY `jumlah_akhir` BIGINT NOT NULL');
                DB::statement('ALTER TABLE `spd_lss` MODIFY `jumlah` BIGINT NOT NULL, MODIFY `potongan` BIGINT NOT NULL DEFAULT 0, MODIFY `jumlah_akhir` BIGINT NOT NULL');
            } catch (\Throwable $e) {
                // Ignore if already modified
            }
        }
    }

    public function down(): void
    {
        // Non-destructive down
    }
};
