<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PpdLs extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'ppd_lss';

    protected $fillable = [
        'nomor',
        'jumlah',
        'nama_bendahara',
        'no_rek',
        'no_sk',
        'tanggal_sk',
        'tanggal_bayar',
        'unit_blud_id',
        'rekanan_id',
        'tahun_anggaran',
        'kode_rekening',
        'mode_rekening',
        'rencana_kebutuhan_id',
        'uraian',
        'keterangan',
        'rekening_asal_id',
        'bank_asal',
        'kepada',
        'npwp',
        'bank_tujuan',
        'no_rek_tujuan',
        'potongan',
        'rincian_pajak',
        'jumlah_akhir',
    ];

    protected $casts = [
        'rincian_pajak' => 'array',
    ];

    public function unitBlud()
    {
        return $this->belongsTo(UnitBlud::class);
    }

    public function rekanan()
    {
        return $this->belongsTo(Rekanan::class, 'rekanan_id');
    }

    public function opdLs()
    {
        return $this->hasOne(OpdLs::class, 'ppd_ls_id');
    }
}
