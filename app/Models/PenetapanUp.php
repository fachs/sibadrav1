<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenetapanUp extends Model
{
    use HasFactory;

    public const METODE_PAGU = 'pagu_anggaran';
    public const METODE_RENCANA = 'rencana_pembayaran';

    protected $table = 'penetapan_ups';

    protected $fillable = [
        'unit_blud_id',
        'tahun_anggaran',
        'metode',
        'frekuensi_penggantian',
        'alokasi_metode_bayar',
        'total_belanja',
        'total_ls',
        'total_up_gu',
        'batas_maksimal',
        'besaran_up',
        'no_sk',
        'tanggal_sk',
        'updated_by',
    ];

    protected $casts = [
        'tahun_anggaran' => 'integer',
        'frekuensi_penggantian' => 'integer',
        'alokasi_metode_bayar' => 'array',
        'total_belanja' => 'decimal:2',
        'total_ls' => 'decimal:2',
        'total_up_gu' => 'decimal:2',
        'batas_maksimal' => 'decimal:2',
        'besaran_up' => 'decimal:2',
        'tanggal_sk' => 'date',
    ];

    public function unitBlud()
    {
        return $this->belongsTo(UnitBlud::class, 'unit_blud_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function batasMaksimalDariPagu(float $totalBelanja): float
    {
        if ($totalBelanja <= 500000000.0) {
            return 50000000.0;
        }
        if ($totalBelanja <= 1000000000.0) {
            return 75000000.0;
        }

        return 100000000.0;
    }
}
