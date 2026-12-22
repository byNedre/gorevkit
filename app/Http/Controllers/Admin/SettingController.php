<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\AuditLog;
use App\Models\Withdrawal;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            's' => Settings::all(),
            'locales' => SetLocale::LOCALES,
            'methods' => Withdrawal::METHODS,
        ]);
    }

    public function testMail(Request $request)
    {
        try {
            \Illuminate\Support\Facades\Mail::raw(__('Bu bir test e-postasıdır. E-posta ayarların çalışıyor.'), function ($m) use ($request) {
                $m->to($request->user()->email)->subject(setting('site_name').' · '.__('Test e-postası'));
            });
        } catch (\Throwable $e) {
            return back()->with('error', __('Gönderilemedi: :e', ['e' => $e->getMessage()]));
        }

        return back()->with('success', __('Test e-postası :e adresine gönderildi.', ['e' => $request->user()->email]));
    }

    public function testTelegram(\App\Services\TelegramService $tg)
    {
        return $tg->send(setting('telegram_admin_chat_id'), '✅ '.e(setting('site_name')).': Telegram bildirimleri çalışıyor.')
            ? back()->with('success', __('Test mesajı gönderildi.'))
            : back()->with('error', __('Mesaj gönderilemedi. Bot anahtarını ve sohbet numarasını kontrol edin.'));
    }

    /** Shopier'e sipariş bildirimi (webhook) adresini kaydeder. */
    public function shopierWebhook(\App\Services\ShopierService $shopier)
    {
        if (! setting('shopier_pat')) {
            return back()->with('error', __('Önce Shopier erişim anahtarını kaydedin.'));
        }
        try {
            $shopier->registerWebhook();
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Shopier sipariş bildirimi kaydedildi.'));
    }

    public function update(Request $request)
    {
        $rules = [
            'site_name' => ['required', 'string', 'max:64'],
            'site_tagline' => ['nullable', 'string', 'max:150'],
            'default_locale' => ['required', 'in:'.implode(',', array_keys(SetLocale::LOCALES))],
            'currency' => ['required', 'string', 'max:8'],
            'currency_position' => ['required', 'in:before,after'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:95'],
            'claim_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'auto_approve_hours' => ['required', 'integer', 'min:0', 'max:720'],
            'referral_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'referral_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'min_campaign_quantity' => ['required', 'integer', 'min:1'],
            'min_deposit' => ['required', 'numeric', 'min:0'],
            'max_daily_withdrawals' => ['required', 'integer', 'min:0'],
            'bank_info' => ['nullable', 'string', 'max:1000'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'page_terms' => ['nullable', 'string', 'max:30000'],
            'page_privacy' => ['nullable', 'string', 'max:30000'],
            'page_faq' => ['nullable', 'string', 'max:30000'],
            'wd_ad_balance_bonus' => ['required', 'numeric', 'min:0', 'max:100'],
            'mail_driver' => ['required', 'in:log,smtp,sendmail'],
            'smtp_host' => ['nullable', 'string', 'max:190'],
            'smtp_port' => ['nullable', 'integer'],
            'smtp_username' => ['nullable', 'string', 'max:190'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'mail_from_address' => ['nullable', 'email'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],
            'sms_provider' => ['required', 'in:none,netgsm,http,log'],
            'sms_username' => ['nullable', 'string', 'max:190'],
            'sms_header' => ['nullable', 'string', 'max:20'],
            'sms_http_url' => ['nullable', 'string', 'max:1000'],
            'paytr_merchant_id' => ['nullable', 'string', 'max:64'],
            'card_gateway' => ['sometimes', 'in:paytr,iyzico,shopier'],
            'iyzico_api_key' => ['nullable', 'string', 'max:128'],
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'google_api_key' => ['nullable', 'string', 'max:128'],
            'telegram_bot_username' => ['nullable', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9_]{5,64}$/'],
            'card_fee_percent' => ['required', 'numeric', 'min:0', 'max:20'],
            'telegram_admin_chat_id' => ['nullable', 'string', 'max:64'],
            'telegram_channel_id' => ['nullable', 'string', 'max:64'],
            'home_stats_mode' => ['sometimes', 'in:auto,show,hide'],
            'home_rotating_words' => ['nullable', 'string', 'max:1000'],
            'home_offer_samples' => ['nullable', 'string', 'max:3000'],
            'calc_task_reward' => ['sometimes', 'numeric', 'min:0', 'max:100000'],
            'calc_survey_reward' => ['sometimes', 'numeric', 'min:0', 'max:100000'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_telegram' => ['nullable', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9_]{3,64}$/'],
            'contact_whatsapp' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+ ()-]{7,32}$/'],
        ];
        foreach (array_keys(Withdrawal::METHODS) as $m) {
            $rules["wd_{$m}_min"] = ['required', 'numeric', 'min:0'];
        }
        $rules['logo'] = ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:1024'];
        $rules['favicon'] = ['nullable', 'file', 'mimes:png,ico', 'max:256'];
        $data = $request->validate($rules);
        unset($data['logo'], $data['favicon']);
        foreach (['logo', 'favicon'] as $f) {
            if ($request->boolean("remove_{$f}")) {
                $this->deleteUpload(setting("{$f}_path"));
                $data["{$f}_path"] = '';
            } elseif ($request->hasFile($f)) {
                $file = $request->file($f);
                $ext = strtolower($file->getClientOriginalExtension());
                $name = $f.'-'.\Illuminate\Support\Str::random(8).'.'.$ext;
                $file->move(public_path('uploads'), $name);
                $this->deleteUpload(setting("{$f}_path"));
                $data["{$f}_path"] = 'uploads/'.$name;
            }
        }
        // Şifre alanları boş bırakılırsa mevcut değer korunur
        foreach (['smtp_password', 'sms_password', 'paytr_merchant_key', 'paytr_merchant_salt', 'iyzico_secret_key', 'shopier_pat', 'shopier_webhook_token', 'google_client_secret', 'telegram_bot_token'] as $secret) {
            if ($request->filled($secret)) {
                $data[$secret] = $request->input($secret);
            }
        }
        foreach (['registration_open', 'advertiser_review', 'campaign_auto_approve', 'require_email_verification', 'require_phone_for_withdraw', 'paytr_enabled', 'paytr_test_mode', 'iyzico_enabled', 'iyzico_sandbox', 'shopier_enabled', 'webpush_enabled', 'webpush_new_campaign', 'verify_youtube_enabled', 'verify_telegram_enabled', 'bank_deposit_enabled', 'tg_notify_withdrawal', 'tg_notify_deposit', 'tg_notify_ticket', 'tg_notify_campaign', 'tg_channel_new_campaign', 'home_ticker', 'home_show_leaders', 'home_faq', 'home_offer_samples_show'] as $b) {
            $data[$b] = $request->boolean($b) ? '1' : '0';
        }
        foreach (array_keys(Withdrawal::METHODS) as $m) {
            $data["wd_{$m}_enabled"] = $request->boolean("wd_{$m}_enabled") ? '1' : '0';
        }
        if ($request->boolean('regen_cron') || ! setting('cron_token')) {
            $data['cron_token'] = Str::random(32);
        }
        $data = array_map(fn ($v) => $v ?? '', $data);
        Settings::set($data);
        if (($data['webpush_enabled'] ?? '0') === '1') {
            \App\Services\WebPushService::ensureKeys();
        }
        AuditLog::record('settings.update', null, array_values(array_diff(array_keys($data), ['smtp_password', 'sms_password', 'paytr_merchant_key', 'paytr_merchant_salt', 'iyzico_secret_key', 'shopier_pat', 'shopier_webhook_token', 'google_client_secret', 'telegram_bot_token'])));

        return back()->with('success', __('Ayarlar kaydedildi.'));
    }

    protected function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && ! str_contains($path, '..')) {
            @unlink(public_path($path));
        }
    }
}
