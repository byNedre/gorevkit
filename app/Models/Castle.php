<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Castle extends Model
{
    protected $guarded = ['id'];

    public function getNameAttribute(): string
    {
        return loc($this, 'name') ?? '';
    }

    public function members()
    {
        return $this->hasMany(User::class);
    }
}
