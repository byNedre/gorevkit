<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\Castle;
use App\Models\ChatRoom;
use App\Models\Platform;
use App\Models\TownItem;
use App\Models\WheelSegment;
use Illuminate\Database\Seeder;

/** Topluluk modüllerinin varsayılan içeriği. Tekrar çalıştırılabilir: var olan kaydı ellemez. */
class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        ChatRoom::firstOrCreate(['kind' => 'main'], ['name_tr' => 'Ana Sohbet', 'name_en' => 'Main Chat', 'description' => 'Herkese açık genel sohbet', 'sort' => 0]);
        foreach (['Instagram', 'TikTok', 'YouTube', 'X (Twitter)'] as $i => $name) {
            if ($p = Platform::where('name', $name)->first()) {
                ChatRoom::firstOrCreate(['kind' => 'platform', 'platform_id' => $p->id], [
                    'name_tr' => $name.' Ekibi', 'name_en' => $name.' Team', 'description' => 'Karşılıklı takip ve destek', 'allow_links' => true, 'sort' => 10 + $i,
                ]);
            }
        }
        ChatRoom::firstOrCreate(['kind' => 'team', 'name_tr' => 'Usta Ekip'], ['name_en' => 'Pro Team', 'description' => '5. seviye ve üstü', 'min_level' => 5, 'sort' => 50]);

        if (! Badge::exists()) {
            foreach ([
                ['İlk Adım', 'First Step', 'bi-flag', '#20c997', 'approved_tasks', 1],
                ['Çalışkan', 'Hard Worker', 'bi-lightning-charge', '#0d6efd', 'approved_tasks', 50],
                ['Görev Ustası', 'Task Master', 'bi-gem', '#6f42c1', 'approved_tasks', 250],
                ['Efsane', 'Legend', 'bi-stars', '#d63384', 'approved_tasks', 1000],
                ['Anketör', 'Surveyor', 'bi-ui-checks', '#fd7e14', 'offers', 10],
                ['Sadık', 'Loyal', 'bi-fire', '#dc3545', 'best_streak', 7],
                ['Demir İrade', 'Iron Will', 'bi-shield-fill', '#495057', 'best_streak', 30],
                ['Seviye 10', 'Level 10', 'bi-star-fill', '#ffc107', 'level', 10],
                ['Lider', 'Leader', 'bi-people-fill', '#198754', 'referrals', 5],
                ['İlk Ödeme', 'First Payout', 'bi-cash-coin', '#198754', 'withdrawals', 1],
                ['Şampiyon', 'Champion', 'bi-trophy-fill', '#f5a524', 'crowns', 1],
            ] as [$tr, $en, $icon, $color, $metric, $th]) {
                Badge::create(['name_tr' => $tr, 'name_en' => $en, 'icon' => $icon, 'color' => $color, 'metric' => $metric, 'threshold' => $th]);
            }
        }

        if (! WheelSegment::exists()) {
            foreach ([
                ['0,10 TL', 'money', 0.10, 30, '#5b3df5'], ['0,25 TL', 'money', 0.25, 20, '#7c5cff'], ['1 TL', 'money', 1, 5, '#f5a524'],
                ['+1 Anahtar', 'key', 1, 15, '#20c997'], ['Seri Kalkanı', 'shield', 1, 10, '#0d6efd'], ['Altın Bilet', 'ticket', 1, 15, '#ffc107'],
                ['Pas', 'none', 0, 20, '#adb5bd'],
            ] as [$l, $t, $a, $w, $c]) {
                WheelSegment::create(['label' => $l, 'type' => $t, 'amount' => $a, 'weight' => $w, 'color' => $c]);
            }
        }

        if (! Castle::exists()) {
            foreach ([['Kızıl Şato', 'Red Castle', '🔴', '#dc3545'], ['Mavi Şato', 'Blue Castle', '🔵', '#0d6efd'], ['Yeşil Şato', 'Green Castle', '🟢', '#198754']] as [$tr, $en, $e, $c]) {
                Castle::create(['name_tr' => $tr, 'name_en' => $en, 'emoji' => $e, 'color' => $c]);
            }
        }

        if (! TownItem::exists()) {
            foreach ([
                ['pet', 'Kedi', 'Cat', '🐱', 200, 1], ['pet', 'Köpek', 'Dog', '🐶', 200, 1], ['pet', 'Tilki', 'Fox', '🦊', 500, 3],
                ['pet', 'Baykuş', 'Owl', '🦉', 800, 5], ['pet', 'Ejderha', 'Dragon', '🐲', 3000, 10], ['pet', 'Tek boynuzlu at', 'Unicorn', '🦄', 5000, 15],
            ] as [$k, $tr, $en, $e, $p, $lvl]) {
                TownItem::create(['kind' => $k, 'name_tr' => $tr, 'name_en' => $en, 'emoji' => $e, 'price' => $p, 'min_level' => $lvl]);
            }
        }
    }
}
