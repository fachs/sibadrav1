<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengembalian extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'pengembalians';

    protected $fillable = [
        'tahun_anggaran',
        'tanggal',
        'nomor',
        'jenis_bukti',
        'dasar_pembayaran',
        'peruntukan',
        'no_reg_spm',
        'pihak_ketiga',
        'rekening_penerima',
        'alasan',
        'total_jumlah',
        'penolakan',
        'akun_id',
        'penerimaan_id',
        'rekening_blud_id',
        'dibayar_dari_rekening',
        'unit_blud_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'total_jumlah' => 'decimal:2',
    ];

    public function akun()
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    public function unitBlud()
    {
        return $this->belongsTo(UnitBlud::class, 'unit_blud_id');
    }

    public function penerimaan()
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id', 'id');
    }

    public function rekeningBlud()
    {
        return $this->belongsTo(RekeningBlud::class, 'rekening_blud_id');
    }

    public function rincians()
    {
        return $this->hasMany(PengembalianRincian::class, 'pengembalian_id')->orderBy('id');
    }

    public function getJumlahAttribute(): float
    {
        if ($this->relationLoaded('rincians') && $this->rincians->isNotEmpty()) {
            return (float) $this->rincians->sum('jumlah');
        }

        if (array_key_exists('total_jumlah', $this->attributes) && (float) ($this->attributes['total_jumlah'] ?? 0) > 0) {
            return (float) $this->attributes['total_jumlah'];
        }

        return $this->penerimaan ? (float) $this->penerimaan->jumlah : 0.0;
    }
}
