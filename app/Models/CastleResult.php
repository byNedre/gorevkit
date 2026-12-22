<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CastleResult extends Model
{
    protected $guarded = ['id'];

    public function castle()
    {
        return $this->belongsTo(Castle::class);
    }
}
