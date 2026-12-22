<?php

namespace App\Offerwalls;

use App\Models\OfferwallNetwork;
use Illuminate\Http\Request;

/**
 * Lootably. hash = sha256(userID + ip + revenue + currencyReward + postbackSecret), ayırıcı yok.
 * status=1 kazanç, status=0 geri alma. Başarılı yanıt gövdesi "1" olmalı.
 * Duvar adresi: https://wall.lootably.com/?placementID={app_id}&sid={user_id}
 */
class LootablyDriver implements Driver
{
    public function parse(Request $r, OfferwallNetwork $n): PostbackResult
    {
        $uid = (string) $r->query('userID', '');
        $ip = (string) $r->query('ip', '');
        $revenue = (string) $r->query('revenue', '');
        $reward = (string) $r->query('currencyReward', '');
        $expected = hash('sha256', $uid.$ip.$revenue.$reward.$n->secret_key);
        if ($uid === '' || ! hash_equals($expected, (string) $r->query('hash', ''))) {
            throw new InvalidPostback('hash');
        }

        return new PostbackResult(
            userId: $uid,
            transactionId: (string) $r->query('transactionID'),
            payoutUsd: (float) $revenue,
            isReversal: (string) $r->query('status', '1') === '0',
            offerName: $r->query('offerName'),
            ip: $ip ?: null,
        );
    }

    public function successResponse(): string
    {
        return '1';
    }

    public function postbackTemplate(OfferwallNetwork $n): string
    {
        return $n->postbackUrl().'?userID={userID}&transactionID={transactionID}&ip={ip}&revenue={revenue}&currencyReward={currencyReward}&offerName={offerName}&status={status}&hash={hash}';
    }
}
