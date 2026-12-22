<?php

namespace App\Services;

use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WithdrawalService
{
    public function __construct(protected WalletService $wallet) {}

    public function request(User $user, string $method, float $amount, array $details = []): Withdrawal
    {
        $methods = Withdrawal::enabledMethods();
        if (! isset($methods[$method])) {
            throw new RuntimeException(__('Bu çekim yöntemi kapalı.'));
        }
        $min = (float) setting("wd_{$method}_min", 0);
        if ($amount < $min) {
            throw new RuntimeException(__('Bu yöntem için en az çekim tutarı :m.', ['m' => money($min)]));
        }
        if ($user->earn_balance < 0) {
            throw new RuntimeException(__('Bakiyeniz eksideyken çekim yapılamaz.'));
        }

        if ($method !== 'ad_balance' && setting('require_phone_for_withdraw') === '1' && ! $user->phone_verified_at) {
            throw new RuntimeException(__('Para çekmek için önce Profil sayfasından telefon numaranı doğrulamalısın.'));
        }
        if ($method !== 'ad_balance' && setting('require_email_verification') === '1' && ! $user->hasVerifiedEmail()) {
            throw new RuntimeException(__('Para çekmek için önce e-posta adresini doğrulamalısın.'));
        }

        if ($method !== 'ad_balance' && (int) \App\Models\User::whereKey($user->id)->value('trust_score') < (int) setting('min_trust_withdraw', 20)) {
            throw new RuntimeException(__('Hesabın güvenlik incelemesinde olduğu için şu an para çekemezsin. Destek bileti açabilirsin.'));
        }

        if ($method === 'ad_balance') {
            return $this->transferToAdBalance($user, $amount);
        }

        $maxDaily = (int) setting('max_daily_withdrawals', 1);
        $today = $user->withdrawals()->where('method', '!=', 'ad_balance')->where('created_at', '>=', now()->startOfDay())->count();
        if ($maxDaily > 0 && $today >= $maxDaily) {
            throw new RuntimeException(__('Günlük çekim talebi sınırına ulaştınız.'));
        }
        if ($user->withdrawals()->where('status', 'pending')->exists()) {
            throw new RuntimeException(__('Bekleyen bir çekim talebiniz var.'));
        }

        return DB::transaction(function () use ($user, $method, $amount, $details) {
            $w = Withdrawal::create([
                'user_id' => $user->id, 'method' => $method, 'amount' => round($amount, 2),
                'details' => $details, 'status' => 'pending',
            ]);
            $this->wallet->debit($user, WalletService::EARN, $amount, 'withdraw', __('Çekim talebi #:id', ['id' => $w->id]), $w);
            app(\App\Services\TelegramService::class)->admin('withdrawal', 'Yeni çekim talebi: '.e($user->username).' · '.money($amount).' · '.$method);

            return $w;
        });
    }

    /** Kazancı anında görev veren bakiyesine aktarır, isteğe bağlı bonusla. */
    protected function transferToAdBalance(User $user, float $amount): Withdrawal
    {
        return DB::transaction(function () use ($user, $amount) {
            $bonus = round($amount * (float) setting('wd_ad_balance_bonus', 0) / 100, 2);
            $w = Withdrawal::create([
                'user_id' => $user->id, 'method' => 'ad_balance', 'amount' => round($amount, 2),
                'details' => ['bonus' => $bonus], 'status' => 'paid', 'processed_at' => now(),
            ]);
            $this->wallet->debit($user, WalletService::EARN, $amount, 'transfer', __('Reklam bakiyesine aktarım'), $w);
            $this->wallet->credit($user, WalletService::AD, $amount + $bonus, 'transfer',
                $bonus > 0 ? __('Kazançtan aktarım (+:b bonus)', ['b' => money($bonus)]) : __('Kazançtan aktarım'), $w);

            return $w;
        });
    }

    public function markPaid(Withdrawal $w, User $admin, ?string $note = null, ?string $code = null): void
    {
        DB::transaction(function () use ($w, $admin, $note, $code) {
            $locked = Withdrawal::whereKey($w->id)->lockForUpdate()->first();
            if ($locked->status !== 'pending') {
                throw new RuntimeException(__('Talep zaten işlenmiş.'));
            }
            $locked->update(['status' => 'paid', 'admin_note' => $note, 'payout_code' => $code,
                'processed_by' => $admin->id, 'processed_at' => now()]);
            $locked->user->notify(new \App\Notifications\SiteNotification('Çekim talebin ödendi: :amount', ['amount' => (float) $locked->amount], route('wallet'), 'bi-cash-coin'));
        });
    }

    public function reject(Withdrawal $w, User $admin, string $note): void
    {
        DB::transaction(function () use ($w, $admin, $note) {
            $locked = Withdrawal::whereKey($w->id)->lockForUpdate()->first();
            if ($locked->status !== 'pending') {
                throw new RuntimeException(__('Talep zaten işlenmiş.'));
            }
            $locked->update(['status' => 'rejected', 'admin_note' => $note, 'processed_by' => $admin->id, 'processed_at' => now()]);
            $this->wallet->credit($locked->user, WalletService::EARN, (float) $locked->amount, 'withdraw_refund',
                __('Reddedilen çekim #:id iadesi', ['id' => $locked->id]), $locked, $admin->id);
            $locked->user->notify(new \App\Notifications\SiteNotification('Çekim talebin reddedildi, tutar bakiyene iade edildi: :amount. Neden: :r', ['amount' => (float) $locked->amount, 'r' => $note], route('wallet'), 'bi-x-circle'));
        });
    }
}
