<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'worker_reward' => 'decimal:2',
        'budget_total' => 'decimal:2',
        'budget_spent' => 'decimal:2',
        'requires_account' => 'boolean',
        'budget_refunded' => 'decimal:2',
    ];

    public const STATUSES = ['pending', 'active', 'paused', 'completed', 'rejected', 'cancelled'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function taskType()
    {
        return $this->belongsTo(TaskType::class);
    }

    public function claims()
    {
        return $this->hasMany(TaskClaim::class);
    }

    /** Yeni kullanıcıya verilebilecek boş kota. */
    public function remaining(): int
    {
        return max(0, $this->quantity - $this->completed_count - $this->reserved_count);
    }

    public function progressPercent(): int
    {
        return $this->quantity ? (int) round($this->completed_count * 100 / $this->quantity) : 0;
    }

    public function scopeAvailableFor(Builder $q, User $user): Builder
    {
        return $q->where('status', 'active')
            ->where('user_id', '!=', $user->id)
            ->whereRaw('quantity > completed_count + reserved_count')
            ->where(fn ($w) => $w->where('gender', 'any')->when($user->gender, fn ($x) => $x->orWhere('gender', $user->gender)))
            ->where(fn ($w) => $w->whereNull('city')->orWhere('city', '')->when($user->city, fn ($x) => $x->orWhere('city', $user->city)))
            ->where('min_approved_tasks', '<=', (int) $user->approved_tasks)
            ->whereNotIn('id', TaskClaim::select('campaign_id')->where('user_id', $user->id)->whereNotIn('status', ['expired', 'cancelled']))
            ->whereNotIn('id', \DB::table('hidden_campaigns')->select('campaign_id')->where('user_id', $user->id));
    }
}
