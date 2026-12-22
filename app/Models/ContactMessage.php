<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['read_at' => 'datetime'];

    public static function topics(): array
    {
        return ['general' => __('Genel soru'), 'advertiser' => __('Görev vermek istiyorum'), 'partnership' => __('İş birliği'), 'other' => __('Diğer')];
    }
}
