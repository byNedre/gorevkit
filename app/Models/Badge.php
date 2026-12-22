<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Badge extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public const METRICS = ['approved_tasks', 'offers', 'best_streak', 'level', 'referrals', 'withdrawals', 'crowns'];

    public function getNameAttribute(): string
    {
        return loc($this, 'name') ?? '';
    }

    public static function metricLabels(): array
    {
        return [
            'approved_tasks' => __('Onaylanan görev sayısı'), 'offers' => __('Tamamlanan anket/teklif sayısı'),
            'best_streak' => __('En uzun seri (gün)'), 'level' => __('Seviye'), 'referrals' => __('Davet edilen aktif arkadaş'),
            'withdrawals' => __('Ödenen çekim sayısı'), 'crowns' => __('Kazanılan Şampiyon Tacı'),
        ];
    }
}
