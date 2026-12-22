<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['meta' => 'array', 'last_reply_at' => 'datetime'];

    public const CATEGORIES = ['general', 'task', 'withdrawal', 'offerwall_missing', 'advertiser', 'account'];

    public static function categoryLabels(): array
    {
        return [
            'general' => __('Genel soru'), 'task' => __('Görev / kanıt'), 'withdrawal' => __('Para çekme'),
            'offerwall_missing' => __('Kazancım gelmedi (anket/oyun)'), 'advertiser' => __('Görev veren / kampanya'), 'account' => __('Hesap'),
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(TicketMessage::class)->oldest('id');
    }
}
