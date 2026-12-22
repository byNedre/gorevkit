<?php

namespace App\Offerwalls;

use App\Models\OfferwallNetwork;
use Illuminate\Http\Request;

/**
 * CPX Research. Postback: ?status={status}&trans_id={trans_id}&user_id={user_id}&amount_usd={amount_usd}&hash={secure_hash}
 * status=1 kazanç, status=2 iptal. hash = md5(trans_id + "-" + güvenlik anahtarı).
 * Duvar adresi: https://offers.cpx-research.com/index.php?app_id={app_id}&ext_user_id={user_id}&secure_hash={cpx_hash}
 */
class CpxResearchDriver implements Driver
{
    public function parse(Request $r, OfferwallNetwork $n): PostbackResult
    {
        $trans = (string) $r->query('trans_id', '');
        $expected = md5($trans.'-'.$n->secret_key);
        if ($trans === '' || ! hash_equals($expected, (string) $r->query('hash', ''))) {
            throw new InvalidPostback('hash');
        }

        return new PostbackResult(
            userId: (string) $r->query('user_id'),
            transactionId: $trans,
            payoutUsd: (float) $r->query('amount_usd', 0),
            isReversal: (string) $r->query('status') === '2',
            offerName: $r->query('offer_id') ? 'CPX #'.$r->query('offer_id') : 'CPX Survey',
            ip: $r->query('ip_click'),
        );
    }

    public function successResponse(): string
    {
        return '1';
    }

    public function postbackTemplate(OfferwallNetwork $n): string
    {
        return $n->postbackUrl().'?status={status}&trans_id={trans_id}&user_id={user_id}&amount_usd={amount_usd}&offer_id={offer_ID}&ip_click={ip_click}&hash={secure_hash}';
    }
}
