<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * SMS gönderimi. Sağlayıcı yönetim panelinden seçilir:
 *  - netgsm: Netgsm HTTP GET API (kullanıcı kodu, şifre, başlık)
 *  - http:   herhangi bir sağlayıcının adres şablonu, {phone} ve {message} yer tutucularıyla
 *  - log:    gerçek SMS göndermez, koda storage/logs içinde yazar (test için)
 */
class SmsService
{
    public function enabled(): bool
    {
        return in_array(setting('sms_provider'), ['netgsm', 'http', 'log'], true);
    }

    public static function normalize(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($d, '90') && strlen($d) === 12) {
            $d = substr($d, 2);
        }
        if (str_starts_with($d, '0')) {
            $d = substr($d, 1);
        }

        return $d; // 5XXXXXXXXX
    }

    public function send(string $phone, string $message): void
    {
        $phone = self::normalize($phone);
        switch (setting('sms_provider')) {
            case 'netgsm':
                $r = Http::timeout(15)->get('https://api.netgsm.com.tr/sms/send/get', [
                    'usercode' => setting('sms_username'),
                    'password' => setting('sms_password'),
                    'gsmno' => '90'.$phone,
                    'message' => $message,
                    'msgheader' => setting('sms_header'),
                    'dil' => 'TR',
                ]);
                $body = trim($r->body());
                if (! $r->ok() || ! preg_match('/^0[012]\b/', $body)) {
                    Log::error('Netgsm SMS hatası', ['body' => $body]);
                    throw new RuntimeException(__('SMS gönderilemedi. Lütfen daha sonra tekrar deneyin.'));
                }
                break;
            case 'http':
                $url = strtr((string) setting('sms_http_url'), ['{phone}' => urlencode('90'.$phone), '{message}' => urlencode($message)]);
                $r = Http::timeout(15)->get($url);
                if (! $r->successful()) {
                    Log::error('SMS hatası', ['status' => $r->status(), 'body' => mb_substr($r->body(), 0, 300)]);
                    throw new RuntimeException(__('SMS gönderilemedi. Lütfen daha sonra tekrar deneyin.'));
                }
                break;
            case 'log':
                Log::info("SMS (test) $phone: $message");
                break;
            default:
                throw new RuntimeException(__('SMS gönderimi kapalı.'));
        }
    }
}
