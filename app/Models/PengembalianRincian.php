<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengembalianRincian extends Model
{
    use HasFactory;

    protected $table = 'pengembalian_rincians';

    protected $fillable = [
        'pengembalian_id',
        'kode_rekening',
        'uraian',
        'jumlah',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
    ];

    public function pengembalian()
    {
        return $this->belongsTo(Pengembalian::class, 'pengembalian_id');
    }
}
