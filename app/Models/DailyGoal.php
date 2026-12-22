<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyGoal extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'target' => 'decimal:2', 'reward' => 'decimal:2'];

    public const METRICS = ['tasks_submitted', 'tasks_approved', 'offerwall_count', 'surveys_count', 'offers_count', 'earned_amount'];

    public function getTitleAttribute(): string
    {
        return loc($this, 'title') ?? '';
    }
}
