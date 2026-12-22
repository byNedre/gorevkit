<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deposit extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'processed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
