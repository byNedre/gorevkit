<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Bakiyeyi değiştirmenin TEK yolu. Her hareket bir defter satırı yazar;
 * users tablosundaki bakiye alanları yalnızca hızlı okuma içindir.
 */
class WalletService
{
    public const EARN = 'earn';

    public const AD = 'ad';

    public function move(User $user, string $wallet, float $amount, string $type, ?string $description = null,
        ?Model $reference = null, bool $allowNegative = false, ?int $createdBy = null): LedgerEntry
    {
        $amount = round($amount, 2);
        if ($amount == 0.0) {
            throw new RuntimeException('Tutar sıfır olamaz.');
        }
        $column = $wallet === self::AD ? 'ad_balance' : 'earn_balance';

        return DB::transaction(function () use ($user, $wallet, $amount, $type, $description, $reference, $allowNegative, $createdBy, $column) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $new = round((float) $locked->{$column} + $amount, 2);
            if ($new < 0 && ! $allowNegative) {
                throw new InsufficientBalance(__('Yetersiz bakiye.'));
            }
            $update = [$column => $new];
            if ($wallet === self::EARN && $amount > 0 && in_array($type, ['task_reward', 'offerwall', 'referral', 'bonus'])) {
                $update['total_earned'] = round((float) $locked->total_earned + $amount, 2);
            }
            DB::table('users')->where('id', $user->id)->update($update);
            foreach ($update as $k => $v) {
                $user->setAttribute($k, $v);
            }
            $user->syncOriginalAttributes(array_keys($update));

            return LedgerEntry::create([
                'user_id' => $user->id,
                'wallet' => $wallet,
                'amount' => $amount,
                'balance_after' => $new,
                'type' => $type,
                'description' => $description,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'created_by' => $createdBy,
            ]);
        });
    }

    public function credit(User $u, string $wallet, float $amount, string $type, ?string $desc = null, ?Model $ref = null, ?int $by = null): LedgerEntry
    {
        return $this->move($u, $wallet, abs($amount), $type, $desc, $ref, false, $by);
    }

    public function debit(User $u, string $wallet, float $amount, string $type, ?string $desc = null, ?Model $ref = null, bool $allowNegative = false, ?int $by = null): LedgerEntry
    {
        return $this->move($u, $wallet, -abs($amount), $type, $desc, $ref, $allowNegative, $by);
    }

    /** Defterden yeniden hesaplanan bakiye (denetim ekranı için). */
    public function recalculated(User $user, string $wallet): float
    {
        return round((float) LedgerEntry::where('user_id', $user->id)->where('wallet', $wallet)->sum('amount'), 2);
    }
}
