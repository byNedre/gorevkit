<?php

namespace App\Offerwalls;

use App\Models\OfferwallConversion;
use App\Models\OfferwallNetwork;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfferwallManager
{
    public const DRIVERS = [
        'cpx' => CpxResearchDriver::class,
        'lootably' => LootablyDriver::class,
        'generic' => GenericDriver::class,
    ];

    public function __construct(protected WalletService $wallet) {}

    public function driver(OfferwallNetwork $n): Driver
    {
        $class = self::DRIVERS[$n->driver] ?? GenericDriver::class;

        return app($class);
    }

    /** Postback'i işler. Aynı işlem numarası iki kez yazılmaz. */
    public function handle(Request $request, OfferwallNetwork $network): OfferwallConversion
    {
        if ($network->allowed_ips) {
            $ips = array_filter(array_map('trim', preg_split('/[\s,]+/', $network->allowed_ips)));
            if ($ips && ! in_array($request->ip(), $ips, true)) {
                throw new InvalidPostback('ip');
            }
        }
        $result = $this->driver($network)->parse($request, $network);
        $user = User::find($result->userId);
        if (! $user) {
            throw new InvalidPostback('user');
        }
        $reward = $result->payoutUsd * (float) $network->usd_rate * (float) $network->user_share / 100;
        // Seviye bonusu: her seviye offerwall kazancına ek yüzde verir (üst sınırlı)
        $reward = round($reward * (1 + app(\App\Services\RewardService::class)->levelBonusPercent($user) / 100), 2);

        return DB::transaction(function () use ($network, $result, $user, $reward, $request) {
            $existing = OfferwallConversion::where('offerwall_network_id', $network->id)
                ->where('transaction_id', $result->transactionId)->lockForUpdate()->first();

            if ($result->isReversal) {
                if (! $existing || $existing->status !== 'credited') {
                    return $existing ?? OfferwallConversion::create([
                        'offerwall_network_id' => $network->id, 'user_id' => $user->id,
                        'transaction_id' => $result->transactionId, 'status' => 'reversed',
                        'raw' => $request->getQueryString(),
                    ]);
                }
                $existing->update(['status' => 'reversed']);
                // Geri alma bakiyeyi eksiye düşürebilir; eksi bakiyede çekim kilitlenir.
                $this->wallet->debit($user, WalletService::EARN, (float) $existing->reward, 'chargeback',
                    $network->name.' iptal: '.$existing->offer_name, $existing, true);
                app(\App\Services\FraudService::class)->recalculate($user);

                return $existing;
            }

            if ($existing) {
                return $existing; // tekrar gelen postback
            }
            $conv = OfferwallConversion::create([
                'offerwall_network_id' => $network->id,
                'user_id' => $user->id,
                'transaction_id' => $result->transactionId,
                'offer_name' => mb_substr((string) $result->offerName, 0, 250),
                'payout_usd' => $result->payoutUsd,
                'reward' => $reward,
                'status' => 'credited',
                'ip' => $result->ip,
                'raw' => mb_substr((string) $request->getQueryString(), 0, 2000),
            ]);
            if ($reward > 0) {
                $this->wallet->credit($user, WalletService::EARN, $reward, 'offerwall',
                    $network->name.': '.$conv->offer_name, $conv);
                $user->increment('xp', 2);
                app(\App\Services\CommunityService::class)->onOfferCompleted($user);
            }

            return $conv;
        });
    }
}
