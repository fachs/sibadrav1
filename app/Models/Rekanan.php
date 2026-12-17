<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rekanan extends Model
{
    use SoftDeletes;

    protected $table = 'rekanans';

    protected $guarded = ['id'];

    public function unitBlud(): BelongsTo
    {
        return $this->belongsTo(UnitBlud::class, 'unit_blud_id');
    }
}
