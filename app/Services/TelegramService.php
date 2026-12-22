<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Telegram botu ile yöneticiye anlık uyarı ve kanala yeni görev duyurusu. */
class TelegramService
{
    public function enabled(): bool
    {
        return (bool) setting('telegram_bot_token');
    }

    public function send(?string $chatId, string $text): bool
    {
        if (! $this->enabled() || ! $chatId) {
            return false;
        }
        try {
            $r = Http::timeout(4)->asForm()->post('https://api.telegram.org/bot'.setting('telegram_bot_token').'/sendMessage', [
                'chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true',
            ]);

            return $r->successful();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Yöneticiye uyarı (ör. yeni çekim talebi). */
    public function admin(string $event, string $text): void
    {
        if (setting('tg_notify_'.$event, '1') === '1') {
            $this->send(setting('telegram_admin_chat_id'), '🔔 '.e(setting('site_name')).": $text");
        }
    }

    /** Herkese açık kanala duyuru (ör. yeni görev yayında). */
    public function channel(string $text): void
    {
        $this->send(setting('telegram_channel_id'), $text);
    }
}
