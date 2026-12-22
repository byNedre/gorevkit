<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BossEvent extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'prize_pool' => 'decimal:2'];

    public function hits()
    {
        return $this->hasMany(BossHit::class);
    }

    public static function current(): ?self
    {
        return static::where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now())->latest('id')->first();
    }
}
