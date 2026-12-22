<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskType extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_image' => 'boolean',
        'requires_text' => 'boolean',
        'min_price' => 'decimal:2',
    ];

    public function platform()
    {
        return $this->belongsTo(Platform::class);
    }

    public function getNameAttribute(): string
    {
        return loc($this, 'name') ?? '';
    }

    public function getTextLabelAttribute(): ?string
    {
        return loc($this, 'text_label');
    }
}
