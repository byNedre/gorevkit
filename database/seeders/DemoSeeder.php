<?php

namespace Database\Seeders;

use App\Models\TaskType;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\WalletService;
use Illuminate\Database\Seeder;

/** Satış demosu için örnek görev veren, görev yapan ve kampanyalar. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $wallet = app(WalletService::class);
        $admin = User::firstOrCreate(['email' => 'admin@demo.test'], [
            'name' => 'Demo Yönetici', 'username' => 'yonetici', 'password' => 'demo1234',
        ]);
        if (! $admin->isAdmin()) {
            $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
        }
        $adv = User::firstOrCreate(['email' => 'reklamveren@demo.test'], [
            'name' => 'Demo Reklamveren', 'username' => 'reklamveren', 'password' => 'demo1234',
        ]);
        User::firstOrCreate(['email' => 'uye@demo.test'], [
            'name' => 'Demo Üye', 'username' => 'uye', 'password' => 'demo1234', 'gender' => 'male', 'city' => 'İstanbul',
        ]);
        if ($adv->campaigns()->exists()) {
            return;
        }
        $wallet->credit($adv, WalletService::AD, 2000, 'deposit', 'Demo bakiye');
        $service = app(CampaignService::class);
        $samples = [
            ['Instagram', 'Takip et', 'Kafe sayfamızı takip et', 'https://instagram.com/example', 50, 1.20],
            ['YouTube', 'Abone ol', 'Oyun kanalıma abone ol', 'https://youtube.com/@example', 40, 1.80],
            ['TikTok', 'Video beğen', 'Yeni videomu beğen', 'https://tiktok.com/@example/video/1', 100, 0.60],
            ['Web sitesi', 'Siteye üye ol', 'Bültenimize ücretsiz üye ol', 'https://example.com/bulten', 30, 3.50],
            ['Telegram', 'Kanala katıl', 'Kampanya kanalımıza katıl', 'https://t.me/example', 60, 1.00],
        ];
        foreach ($samples as [$platform, $type, $title, $url, $qty, $price]) {
            $t = TaskType::whereHas('platform', fn ($q) => $q->where('name', $platform))->where('name_tr', $type)->first();
            if (! $t) {
                continue;
            }
            $c = $service->create($adv, $t, [
                'title' => $title, 'target_url' => $url, 'quantity' => $qty, 'unit_price' => $price,
                'description' => "1. Bağlantıyı aç.\n2. İşlemi yap.\n3. Ekran görüntüsünü yükle.",
            ]);
            $c->update(['status' => 'active']);
        }
    }
}
