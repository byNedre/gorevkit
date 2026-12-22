<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WheelSpin extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2'];

    public function segment()
    {
        return $this->belongsTo(WheelSegment::class, 'wheel_segment_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
