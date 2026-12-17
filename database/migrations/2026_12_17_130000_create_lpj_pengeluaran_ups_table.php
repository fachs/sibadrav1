<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lpj_pengeluaran_ups')) {
            Schema::create('lpj_pengeluaran_ups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unit_blud_id')->constrained('unit_bluds')->cascadeOnUpdate()->restrictOnDelete();
                $table->unsignedSmallInteger('tahun_anggaran');
                $table->string('nomor', 100)->unique();
                $table->unsignedTinyInteger('bulan');
                $table->date('tanggal_dibuat');
                $table->text('uraian')->nullable();
                $table->bigInteger('total_jumlah')->default(0);
                $table->string('status', 30)->default('draft');
                $table->unsignedBigInteger('disahkan_oleh')->nullable();
                $table->timestamp('disahkan_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['unit_blud_id', 'tahun_anggaran']);
            });
        }

        if (!Schema::hasTable('lpj_pengeluaran_up_items')) {
            Schema::create('lpj_pengeluaran_up_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lpj_pengeluaran_up_id')->constrained('lpj_pengeluaran_ups')->cascadeOnDelete();
                $table->unsignedBigInteger('bku_bendahara_pengeluaran_id');
                $table->string('no_transaksi', 255)->nullable();
                $table->date('tanggal')->nullable();
                $table->string('kode_rekening', 100)->nullable();
                $table->text('uraian')->nullable();
                $table->bigInteger('jumlah')->default(0);
                $table->timestamps();

                $table->index('bku_bendahara_pengeluaran_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lpj_pengeluaran_up_items');
        Schema::dropIfExists('lpj_pengeluaran_ups');
    }
};
