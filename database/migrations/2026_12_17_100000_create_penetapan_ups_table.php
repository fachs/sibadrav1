<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('penetapan_ups')) {
            Schema::create('penetapan_ups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('unit_blud_id');
                $table->integer('tahun_anggaran');
                $table->string('metode', 50)->default('pagu_anggaran');
                $table->integer('frekuensi_penggantian')->default(12);
                $table->json('alokasi_metode_bayar')->nullable();
                $table->decimal('total_belanja', 18, 2)->default(0);
                $table->decimal('total_ls', 18, 2)->default(0);
                $table->decimal('total_up_gu', 18, 2)->default(0);
                $table->decimal('batas_maksimal', 18, 2)->default(0);
                $table->decimal('besaran_up', 18, 2)->default(0);
                $table->string('no_sk', 150)->nullable();
                $table->date('tanggal_sk')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['unit_blud_id', 'tahun_anggaran'], 'penetapan_ups_unit_tahun_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penetapan_ups');
    }
};
