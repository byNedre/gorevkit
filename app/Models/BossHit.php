<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BossHit extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['reward' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
