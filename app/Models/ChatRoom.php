<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatRoom extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'allow_links' => 'boolean'];

    public const KINDS = ['main', 'platform', 'team'];

    public function getNameAttribute(): string
    {
        return loc($this, 'name') ?? '';
    }

    public function platform()
    {
        return $this->belongsTo(Platform::class);
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'chat_room_members')->withPivot('last_read_id')->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    /** Ana sohbete herkes otomatik üyedir; diğer ekiplere katılmak gerekir. */
    public function isMember(User $u): bool
    {
        return $this->kind === 'main' || $this->members()->whereKey($u->id)->exists();
    }

    public function canJoin(User $u): bool
    {
        return $this->is_active && $u->level() >= $this->min_level;
    }
}
