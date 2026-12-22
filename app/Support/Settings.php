<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Yönetim panelinden değiştirilen tüm ayarlar. Koda dokunmadan site davranışı buradan yönetilir.
 */
class Settings
{
    public const DEFAULTS = [
        'site_name' => 'GörevSitesi',
        'site_tagline' => '',
        'default_locale' => 'tr',
        'currency' => 'TL',
        'currency_position' => 'after', // before | after
        'registration_open' => '1',
        'commission_percent' => '30', // görev verenin ödediğinden site payı
        'claim_minutes' => '60', // görevi üzerine alma süresi
        'auto_approve_hours' => '48', // görev veren bu sürede onaylamazsa otomatik onay
        'advertiser_review' => '1', // görev veren kanıtları kendisi onaylayabilir
        'referral_percent' => '10',
        'referral_days' => '30',
        'first_withdraw_manual' => '1',
        'min_campaign_quantity' => '10',
        'campaign_auto_approve' => '0', // yeni kampanyalar yönetici onayı olmadan yayına girsin
        'bank_info' => "Banka: \nAlıcı: \nIBAN: TR",
        'min_deposit' => '50',
        'max_daily_withdrawals' => '1',
        // Çekim yöntemleri: açık/kapalı ve en düşük tutar
        'wd_bank_enabled' => '1', 'wd_bank_min' => '200',
        'wd_papara_enabled' => '1', 'wd_papara_min' => '100',
        'wd_google_play_enabled' => '1', 'wd_google_play_min' => '50',
        'wd_app_store_enabled' => '1', 'wd_app_store_min' => '50',
        'wd_steam_enabled' => '1', 'wd_steam_min' => '50',
        'wd_playstation_enabled' => '1', 'wd_playstation_min' => '100',
        'wd_ad_balance_enabled' => '1', 'wd_ad_balance_min' => '20', 'wd_ad_balance_bonus' => '10',
        'primary_color' => '#5b3df5',
        'footer_text' => '',
        'logo_path' => '', 'favicon_path' => '',
        'cron_token' => '',
        // E-posta (SMTP) — paylaşımlı hostingde .env yerine panelden girilir
        'mail_driver' => 'log', // log | smtp | sendmail
        'smtp_host' => '', 'smtp_port' => '587', 'smtp_username' => '', 'smtp_password' => '', 'smtp_encryption' => 'tls',
        'mail_from_address' => '', 'mail_from_name' => '',
        'require_email_verification' => '0',
        // SMS
        'sms_provider' => 'none', // none | netgsm | http | log
        'sms_username' => '', 'sms_password' => '', 'sms_header' => '', 'sms_http_url' => '',
        'require_phone_for_withdraw' => '0',
        // Elde tutma
        'checkin_enabled' => '1',
        'checkin_rewards' => '0.10,0.10,0.15,0.15,0.20,0.25,1.00', // 7 günlük döngü
        'checkin_day30_bonus' => '5',
        'checkin_requires_task' => '1', // ödül için o gün en az 1 görev/anket gerekli
        'monthly_shields' => '1',
        'goals_chest_reward' => '0.50', // günün tüm hedefleri bitince sandık
        'level_offer_bonus_step' => '1', // seviye başına offerwall bonusu (%)
        'level_offer_bonus_max' => '10',
        'leaderboard_enabled' => '1',
        'leaderboard_prizes' => '50,30,20',
        'onboarding_reward' => '2',
        // Dolandırıcılık
        'vpn_check' => 'none', 'proxycheck_key' => '', 'vpn_block_tasks' => '0',
        'min_trust_withdraw' => '20', 'auto_approve_min_trust' => '30', 'fast_submit_seconds' => '20',
        // Telegram
        'telegram_bot_token' => '', 'telegram_admin_chat_id' => '', 'telegram_channel_id' => '',
        'tg_notify_withdrawal' => '1', 'tg_notify_deposit' => '1', 'tg_notify_ticket' => '1', 'tg_notify_campaign' => '1',
        'tg_channel_new_campaign' => '1',
        // PayTR
        'paytr_enabled' => '0', 'paytr_merchant_id' => '', 'paytr_merchant_key' => '', 'paytr_merchant_salt' => '',
        'paytr_test_mode' => '1', 'card_gateway' => 'paytr', 'iyzico_enabled' => '0', 'iyzico_api_key' => '', 'iyzico_secret_key' => '', 'iyzico_sandbox' => '1', 'shopier_enabled' => '0', 'shopier_pat' => '', 'shopier_webhook_token' => '', 'verify_youtube_enabled' => '0', 'google_client_id' => '', 'google_client_secret' => '', 'google_api_key' => '', 'verify_telegram_enabled' => '0', 'telegram_bot_username' => '', 'webpush_enabled' => '0', 'webpush_new_campaign' => '0', 'vapid_public' => '', 'vapid_private' => '', 'card_fee_percent' => '0', 'bank_deposit_enabled' => '1',
        // Topluluk (v0.3) — her modül panelden açılıp kapanır
        'feature_chat' => '1', 'chat_min_approved' => '1', 'chat_slow_seconds' => '5',
        'feature_live_feed' => '1',
        'feature_badges' => '1', 'feature_crown' => '1',
        'feature_social_accounts' => '1', 'onboarding_social_count' => '2',
        'referral_bonus_enabled' => '0', 'referral_bonus_tasks' => '20', 'referral_bonus_referrer' => '15', 'referral_bonus_referee' => '15',
        // Şans oyunları: hukuki risk nedeniyle varsayılan kapalı
        'feature_wheel' => '0', 'wheel_tasks_per_key' => '5',
        'feature_lottery' => '0', 'lottery_prize' => '100', 'lottery_day' => '0', 'lottery_hour' => '21',
        // Şato (eski adı: kasaba; ayar anahtarları town_* olarak kaldı)
        'feature_town' => '1', 'town_coins_task' => '10', 'town_coins_offer' => '2', 'castle_race_reward' => '0.50', 'castle_change_days' => '7',
        'feature_pwa' => '1',
        'home_ticker' => '1', 'home_stats_mode' => 'auto', 'home_show_leaders' => '1', 'home_rotating_words' => '', 'home_faq' => '1',
        'home_offer_samples_show' => '1', 'home_offer_samples' => '', 'calc_task_reward' => '0.75', 'calc_survey_reward' => '6', 'calc_game_reward' => '75',
        'contact_email' => '', 'contact_telegram' => '', 'contact_whatsapp' => '',
    ];

    protected static ?array $cache = null;

    public static function all(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }
        $stored = [];
        try {
            if (is_installed() && Schema::hasTable('settings')) {
                $stored = Cache::rememberForever('site_settings', fn () => DB::table('settings')->pluck('value', 'key')->all());
            }
        } catch (\Throwable) {
            $stored = [];
        }

        return static::$cache = array_merge(self::DEFAULTS, $stored);
    }

    public static function get(string $key, $default = null)
    {
        return static::all()[$key] ?? $default;
    }

    public static function set(array $values): void
    {
        foreach ($values as $k => $v) {
            DB::table('settings')->updateOrInsert(['key' => $k], ['value' => is_bool($v) ? ($v ? '1' : '0') : $v]);
        }
        static::flush();
    }

    public static function flush(): void
    {
        Cache::forget('site_settings');
        static::$cache = null;
    }
}
