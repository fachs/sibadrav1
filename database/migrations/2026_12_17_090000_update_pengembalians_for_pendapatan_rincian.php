<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengembalians')) {
            Schema::table('pengembalians', function (Blueprint $table) {
                if (!Schema::hasColumn('pengembalians', 'tahun_anggaran')) {
                    $table->string('tahun_anggaran', 20)->nullable()->after('id');
                }
                if (!Schema::hasColumn('pengembalians', 'rekening_blud_id')) {
                    $table->foreignId('rekening_blud_id')->nullable()->after('penerimaan_id')
                        ->constrained('rekening_bluds')->cascadeOnUpdate()->nullOnDelete();
                }
                if (!Schema::hasColumn('pengembalians', 'dibayar_dari_rekening')) {
                    $table->string('dibayar_dari_rekening', 150)->nullable()->after('rekening_blud_id');
                }
                if (!Schema::hasColumn('pengembalians', 'rekening_penerima')) {
                    $table->string('rekening_penerima', 255)->nullable()->after('pihak_ketiga');
                }
                if (!Schema::hasColumn('pengembalians', 'alasan')) {
                    $table->text('alasan')->nullable()->after('rekening_penerima');
                }
                if (!Schema::hasColumn('pengembalians', 'total_jumlah')) {
                    $table->decimal('total_jumlah', 18, 2)->default(0)->after('alasan');
                }
            });

            if (DB::getDriverName() === 'mysql') {
                foreach ([
                    'ALTER TABLE `pengembalians` MODIFY `penerimaan_id` BIGINT UNSIGNED NULL',
                    'ALTER TABLE `pengembalians` MODIFY `akun_id` BIGINT UNSIGNED NULL',
                    'ALTER TABLE `pengembalians` MODIFY `jenis_bukti` VARCHAR(255) NULL',
                    'ALTER TABLE `pengembalians` MODIFY `dasar_pembayaran` VARCHAR(255) NULL',
                    'ALTER TABLE `pengembalians` MODIFY `peruntukan` TEXT NULL',
                    'ALTER TABLE `pengembalians` MODIFY `no_reg_spm` VARCHAR(255) NULL',
                    'ALTER TABLE `pengembalians` MODIFY `penolakan` TEXT NULL',
                ] as $sql) {
                    try {
                        DB::statement($sql);
                    } catch (\Throwable $e) {
                        // Ignore if column or FK already altered
                    }
                }
            } else {
                try {
                    Schema::table('pengembalians', function (Blueprint $table) {
                        $table->unsignedBigInteger('penerimaan_id')->nullable()->change();
                        $table->unsignedBigInteger('akun_id')->nullable()->change();
                        $table->string('jenis_bukti')->nullable()->change();
                        $table->string('dasar_pembayaran')->nullable()->change();
                        $table->text('peruntukan')->nullable()->change();
                        $table->string('no_reg_spm')->nullable()->change();
                        $table->text('penolakan')->nullable()->change();
                    });
                } catch (\Throwable $e) {
                    // Ignore if driver cannot alter legacy columns
                }
            }
        }

        if (!Schema::hasTable('pengembalian_rincians')) {
            Schema::create('pengembalian_rincians', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pengembalian_id')->constrained('pengembalians')->cascadeOnUpdate()->cascadeOnDelete();
                $table->string('kode_rekening', 100);
                $table->string('uraian', 255)->nullable();
                $table->decimal('jumlah', 18, 2);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian_rincians');

        if (Schema::hasTable('pengembalians')) {
            Schema::table('pengembalians', function (Blueprint $table) {
                if (Schema::hasColumn('pengembalians', 'rekening_blud_id')) {
                    $table->dropConstrainedForeignId('rekening_blud_id');
                }
                foreach (['tahun_anggaran', 'dibayar_dari_rekening', 'rekening_penerima', 'alasan', 'total_jumlah'] as $col) {
                    if (Schema::hasColumn('pengembalians', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
