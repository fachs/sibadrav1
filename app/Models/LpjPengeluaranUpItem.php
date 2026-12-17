<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjPengeluaranUpItem extends Model
{
    protected $table = 'lpj_pengeluaran_up_items';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'integer',
    ];

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(LpjPengeluaranUp::class, 'lpj_pengeluaran_up_id');
    }

    public function bku(): BelongsTo
    {
        return $this->belongsTo(BkuBendaharaPengeluaran::class, 'bku_bendahara_pengeluaran_id');
    }
}
