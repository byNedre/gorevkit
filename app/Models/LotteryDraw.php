<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LotteryDraw extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['draw_at' => 'datetime', 'prize' => 'decimal:2'];

    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function tickets()
    {
        return $this->hasMany(LotteryTicket::class);
    }
}
