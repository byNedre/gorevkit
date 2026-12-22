<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialAccount extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function platform()
    {
        return $this->belongsTo(Platform::class);
    }

    public static function normalize(string $h): string
    {
        $h = trim($h);
        $h = preg_replace('#^https?://(www\.)?[^/]+/#i', '', $h);
        $h = trim($h, "/@ \t");

        return mb_strtolower(mb_substr($h, 0, 100));
    }
}
