<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['details' => 'array', 'amount' => 'decimal:2', 'fee' => 'decimal:2', 'processed_at' => 'datetime'];

    /** method => [ikon, gerekli alanlar] */
    public const METHODS = [
        'bank' => ['icon' => 'bi-bank', 'fields' => ['full_name', 'iban']],
        'papara' => ['icon' => 'bi-wallet2', 'fields' => ['full_name', 'papara_no']],
        'google_play' => ['icon' => 'bi-google-play', 'fields' => []],
        'app_store' => ['icon' => 'bi-apple', 'fields' => []],
        'steam' => ['icon' => 'bi-steam', 'fields' => []],
        'playstation' => ['icon' => 'bi-playstation', 'fields' => []],
        'ad_balance' => ['icon' => 'bi-megaphone', 'fields' => []],
    ];

    public static function enabledMethods(): array
    {
        return array_filter(self::METHODS, fn ($m, $k) => setting("wd_{$k}_enabled") === '1', ARRAY_FILTER_USE_BOTH);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
