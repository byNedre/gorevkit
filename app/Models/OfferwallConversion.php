<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferwallConversion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['payout_usd' => 'decimal:4', 'reward' => 'decimal:2'];

    public function network()
    {
        return $this->belongsTo(OfferwallNetwork::class, 'offerwall_network_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
