<?php

namespace Database\Seeders;

use App\Models\OfferwallNetwork;
use App\Models\Platform;
use App\Models\TaskType;
use Illuminate\Database\Seeder;

/** Kurulumda yüklenen varsayılan platformlar, görev türleri ve offerwall kayıtları. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['Instagram', 'bi-instagram', '#E1306C', [
                ['Takip et', 'Follow', 1.00, false], ['Gönderi beğen', 'Like post', 0.50, false],
                ['Yorum yap', 'Comment', 1.50, true], ['Reels izle + beğen', 'Watch & like Reels', 0.75, false],
            ]],
            ['TikTok', 'bi-tiktok', '#000000', [
                ['Takip et', 'Follow', 1.00, false], ['Video beğen', 'Like video', 0.50, false], ['Yorum yap', 'Comment', 1.50, true],
            ]],
            ['YouTube', 'bi-youtube', '#FF0000', [
                ['Abone ol', 'Subscribe', 1.50, false], ['Video beğen', 'Like video', 0.50, false],
                ['Video izle (en az 1 dk)', 'Watch video (1+ min)', 0.75, false], ['Yorum yap', 'Comment', 1.50, true],
            ]],
            ['X (Twitter)', 'bi-twitter-x', '#111111', [
                ['Takip et', 'Follow', 1.00, false], ['Beğen', 'Like', 0.50, false], ['Retweet', 'Retweet', 0.75, false],
            ]],
            ['Telegram', 'bi-telegram', '#229ED9', [
                ['Kanala katıl', 'Join channel', 1.00, false],
            ]],
            ['Uygulama', 'bi-phone', '#34A853', [
                ['Uygulama indir + aç', 'Install & open app', 3.00, true],
            ]],
            ['Web sitesi', 'bi-globe', '#6f42c1', [
                ['Siteye üye ol', 'Sign up on website', 3.00, true],
                ['Siteyi ziyaret et (en az 1 dk)', 'Visit website (1+ min)', 0.75, false],
            ]],
        ];
        foreach ($catalog as $i => [$name, $icon, $color, $types]) {
            $p = Platform::firstOrCreate(['slug' => \Str::slug($name)], ['name' => $name, 'icon' => $icon, 'color' => $color, 'sort' => $i]);
            foreach ($types as [$tr, $en, $min, $text]) {
                $auto = ['youtube' => ['Abone ol' => 'youtube_subscribe', 'Video beğen' => 'youtube_like'], 'telegram' => ['Kanala katıl' => 'telegram_join']][$p->slug][$tr] ?? null;
                TaskType::firstOrCreate(['platform_id' => $p->id, 'name_tr' => $tr], ['auto_verify' => $auto,
                    'name_en' => $en, 'min_price' => $min, 'requires_image' => true, 'requires_text' => $text,
                    'text_label_tr' => $text ? 'Kullanıcı adın / bağlantı' : 'Kullanıcı adın',
                    'text_label_en' => $text ? 'Your username / link' : 'Your username',
                ]);
            }
        }

        if (! \App\Models\DailyGoal::exists()) {
            foreach ([
                ['1 görev gönder', 'Submit 1 task', 'tasks_submitted', 1, 0.10],
                ['1 anket tamamla', 'Complete 1 survey', 'surveys_count', 1, 0.15],
                ['3 görevin onaylansın', 'Get 3 tasks approved', 'tasks_approved', 3, 0.25],
            ] as $i => [$tr, $en, $m, $t, $r]) {
                \App\Models\DailyGoal::create(['title_tr' => $tr, 'title_en' => $en, 'metric' => $m, 'target' => $t, 'reward' => $r, 'sort' => $i]);
            }
        }

        $this->call(CommunitySeeder::class);

        $walls = [
            ['cpx', 'CPX Research', 'cpx', 'surveys', 'https://offers.cpx-research.com/index.php?app_id={app_id}&ext_user_id={user_id}&secure_hash={cpx_hash}&username={username}&subid_1=&subid_2='],
        ];
        foreach ($walls as $i => [$slug, $name, $driver, $cat, $url]) {
            OfferwallNetwork::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'driver' => $driver, 'category' => $cat, 'iframe_url' => $url, 'sort' => $i,
                'user_share' => 60, 'usd_rate' => 35, 'is_active' => false,
            ]);
        }
    }
}
