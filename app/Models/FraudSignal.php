<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FraudSignal extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['resolved' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function related()
    {
        return $this->belongsTo(User::class, 'related_user_id');
    }
}
