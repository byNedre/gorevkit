<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferwallNetwork extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'user_share' => 'decimal:2', 'usd_rate' => 'decimal:4'];

    protected $hidden = ['secret_key', 'api_key'];

    public function conversions()
    {
        return $this->hasMany(OfferwallConversion::class);
    }

    public function postbackUrl(): string
    {
        return url('/postback/'.$this->slug);
    }

    /** Kullanıcıya gösterilecek duvar adresi. */
    public function wallUrl(User $user): ?string
    {
        if (! $this->iframe_url) {
            return null;
        }
        $repl = [
            '{user_id}' => $user->id,
            '{app_id}' => (string) $this->app_id,
            '{api_key}' => (string) $this->api_key,
            '{username}' => urlencode($user->username),
            '{email}' => urlencode($user->email),
            '{gender}' => $user->gender === 'female' ? 'f' : ($user->gender === 'male' ? 'm' : ''),
            '{cpx_hash}' => md5($user->id.'-'.$this->secret_key),
        ];

        return strtr($this->iframe_url, $repl);
    }
}
