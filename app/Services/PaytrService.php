<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * PayTR iFrame API ile kartla bakiye yükleme.
 * 1) getToken: sunucudan token alınır, kullanıcıya https://www.paytr.com/odeme/guvenli/{token} iframe'i gösterilir.
 * 2) callback: PayTR sonucu bildirir; hash doğrulanır, bakiye yalnızca burada eklenir. Yanıt düz "OK".
 */
class PaytrService
{
    public function __construct(protected WalletService $wallet) {}

    public function enabled(): bool
    {
        return setting('paytr_enabled') === '1' && setting('paytr_merchant_id') && setting('paytr_merchant_key') && setting('paytr_merchant_salt');
    }

    public function feePercent(): float
    {
        return (float) setting('card_fee_percent', 0);
    }

    /** Kullanıcının bakiyesine geçecek tutar için ödeme başlatır, iframe token'ı döner. */
    public function start(User $user, float $amount, Request $request): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException(__('Kartla ödeme şu anda kapalı.'));
        }
        $fee = round($amount * $this->feePercent() / 100, 2);
        $total = round($amount + $fee, 2);
        $oid = 'D'.now()->format('ymdHis').Str::upper(Str::random(8));

        $deposit = Deposit::create([
            'user_id' => $user->id, 'method' => 'paytr', 'merchant_oid' => $oid, 'amount' => $amount, 'fee' => $fee,
            'sender_name' => $user->name, 'status' => 'pending',
        ]);

        $merchantId = setting('paytr_merchant_id');
        $email = Str::ascii($user->email);
        $ip = $request->ip();
        $paymentAmount = (int) round($total * 100);
        $basket = base64_encode(json_encode([[Str::ascii(setting('site_name')).' bakiye', number_format($total, 2, '.', ''), 1]]));
        $noInstallment = '1';
        $maxInstallment = '0';
        $currency = 'TL';
        $testMode = setting('paytr_test_mode') === '1' ? '1' : '0';
        $hashStr = $merchantId.$ip.$oid.$email.$paymentAmount.$basket.$noInstallment.$maxInstallment.$currency.$testMode;
        $token = base64_encode(hash_hmac('sha256', $hashStr.setting('paytr_merchant_salt'), setting('paytr_merchant_key'), true));

        $response = Http::asForm()->timeout(20)->post('https://www.paytr.com/odeme/api/get-token', [
            'merchant_id' => $merchantId,
            'user_ip' => $ip,
            'merchant_oid' => $oid,
            'email' => $email,
            'payment_amount' => $paymentAmount,
            'paytr_token' => $token,
            'user_basket' => $basket,
            'debug_on' => $testMode,
            'no_installment' => $noInstallment,
            'max_installment' => $maxInstallment,
            'user_name' => Str::limit($user->name, 60, ''),
            'user_address' => 'Türkiye',
            'user_phone' => $user->phone ? '0'.$user->phone : '05000000000',
            'merchant_ok_url' => route('advertiser.balance', ['paytr' => 'ok']),
            'merchant_fail_url' => route('advertiser.balance', ['paytr' => 'fail']),
            'timeout_limit' => 30,
            'currency' => $currency,
            'test_mode' => $testMode,
            'lang' => app()->getLocale() === 'en' ? 'en' : 'tr',
        ]);
        $json = $response->json();
        if (($json['status'] ?? null) !== 'success') {
            $deposit->update(['status' => 'rejected', 'gateway_response' => mb_substr($response->body(), 0, 1000)]);
            throw new RuntimeException(__('Ödeme başlatılamadı: :r', ['r' => $json['reason'] ?? 'PayTR']));
        }

        return ['token' => $json['token'], 'deposit' => $deposit, 'total' => $total];
    }

    /** PayTR bildirimi. Geçerliyse true döner (yanıt "OK" olmalı). */
    public function callback(Request $request): bool
    {
        $oid = (string) $request->input('merchant_oid');
        $status = (string) $request->input('status');
        $total = (string) $request->input('total_amount');
        $expected = base64_encode(hash_hmac('sha256', $oid.setting('paytr_merchant_salt').$status.$total, setting('paytr_merchant_key'), true));
        if (! hash_equals($expected, (string) $request->input('hash'))) {
            return false;
        }

        DB::transaction(function () use ($oid, $status, $request) {
            $d = Deposit::where('merchant_oid', $oid)->lockForUpdate()->first();
            if (! $d || $d->status !== 'pending') {
                return; // bilinmeyen veya daha önce işlenmiş bildirim
            }
            $raw = mb_substr(json_encode($request->except('hash')), 0, 1000);
            if ($status === 'success') {
                $d->update(['status' => 'approved', 'processed_at' => now(), 'gateway_response' => $raw]);
                $this->wallet->credit($d->user, WalletService::AD, (float) $d->amount, 'deposit',
                    __('Kartla bakiye yükleme #:id', ['id' => $d->id]), $d);
                $d->user->notify(new \App\Notifications\SiteNotification('Bakiyene :amount yüklendi.', ['amount' => (float) $d->amount], route('advertiser.balance'), 'bi-credit-card'));
                app(\App\Services\TelegramService::class)->admin('deposit', 'Kartla yükleme: '.e($d->user->username).' · '.money($d->amount));
            } else {
                $d->update(['status' => 'rejected', 'processed_at' => now(), 'gateway_response' => $raw,
                    'admin_note' => mb_substr((string) $request->input('failed_reason_msg'), 0, 250)]);
            }
        });

        return true;
    }
}
