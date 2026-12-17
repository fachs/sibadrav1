<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LpjPengeluaranUp extends Model
{
    use SoftDeletes;

    protected $table = 'lpj_pengeluaran_ups';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_dibuat' => 'date',
        'disahkan_at' => 'datetime',
        'bulan' => 'integer',
        'tahun_anggaran' => 'integer',
        'total_jumlah' => 'integer',
    ];

    public function unitBlud(): BelongsTo
    {
        return $this->belongsTo(UnitBlud::class, 'unit_blud_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LpjPengeluaranUpItem::class, 'lpj_pengeluaran_up_id');
    }

    public function disahkanOlehUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }
}
