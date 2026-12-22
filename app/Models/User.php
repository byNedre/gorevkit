<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $guarded = ['id', 'role', 'earn_balance', 'ad_balance', 'total_earned', 'is_banned', 'email_verified_at', 'phone_verified_at', 'streak', 'best_streak', 'last_checkin_on', 'streak_shields', 'shield_month', 'onboarding_claimed_at', 'chat_muted_until', 'wheel_keys', 'key_progress', 'town_coins', 'castle_id', 'castle_changed_at', 'crown_until', 'referral_bonus_paid_at', 'pet_item_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_checkin_on' => 'date',
            'onboarding_claimed_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
            'is_banned' => 'boolean',
            'earn_balance' => 'decimal:2',
            'ad_balance' => 'decimal:2',
            'total_earned' => 'decimal:2',
            'chat_muted_until' => 'datetime',
            'castle_changed_at' => 'datetime',
            'crown_until' => 'date',
            'referral_bonus_paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $u) {
            if (! $u->referral_code) {
                do {
                    $code = strtoupper(Str::random(8));
                } while (static::where('referral_code', $code)->exists());
                $u->referral_code = $code;
            }
        });
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function campaigns()
    {
        return $this->hasMany(Campaign::class);
    }

    public function claims()
    {
        return $this->hasMany(TaskClaim::class);
    }

    public function ledger()
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function deposits()
    {
        return $this->hasMany(Deposit::class);
    }

    /** Seviye: her onaylı görev 10 XP, her seviye 100 XP. */
    public function level(): int
    {
        return intdiv((int) $this->xp, 100) + 1;
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withPivot('created_at');
    }

    public function castle()
    {
        return $this->belongsTo(Castle::class);
    }

    public function pet()
    {
        return $this->belongsTo(TownItem::class, 'pet_item_id');
    }

    public function hasCrown(): bool
    {
        return setting('feature_crown') === '1' && $this->crown_until && $this->crown_until->gte(today());
    }

    /** Sohbette, liderlikte ve kasabada görünen ad: taç, avatar, evcil hayvan. */
    public function displayName(): string
    {
        $pre = ($this->hasCrown() ? '👑 ' : '').(setting('feature_town') === '1' && $this->avatar ? $this->avatar.' ' : '');

        return $pre.$this->username.(setting('feature_town') === '1' && $this->pet_item_id && $this->pet ? ' '.$this->pet->emoji : '');
    }
}
