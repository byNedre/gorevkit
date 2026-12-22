<?php

namespace App\Offerwalls;

use App\Models\OfferwallNetwork;
use Illuminate\Http\Request;

/**
 * Hazır sürücüsü olmayan her ağ için: postback adresine gizli anahtar eklenir (?key=...).
 * Alanlar: user_id, txn_id, payout (USD), status (1 kazanç / 2 iptal), offer.
 */
class GenericDriver implements Driver
{
    public function parse(Request $r, OfferwallNetwork $n): PostbackResult
    {
        if (! $n->secret_key || ! hash_equals((string) $n->secret_key, (string) $r->input('key', ''))) {
            throw new InvalidPostback('key');
        }
        if (! $r->filled('user_id') || ! $r->filled('txn_id')) {
            throw new InvalidPostback('params');
        }

        return new PostbackResult(
            userId: (string) $r->input('user_id'),
            transactionId: (string) $r->input('txn_id'),
            payoutUsd: (float) $r->input('payout', 0),
            isReversal: in_array((string) $r->input('status', '1'), ['2', '0', 'reversed', 'chargeback'], true),
            offerName: $r->input('offer'),
            ip: $r->input('ip'),
        );
    }

    public function successResponse(): string
    {
        return '1';
    }

    public function postbackTemplate(OfferwallNetwork $n): string
    {
        return $n->postbackUrl().'?key='.($n->secret_key ?: 'GIZLI_ANAHTAR').'&user_id={USER_ID}&txn_id={TRANSACTION_ID}&payout={PAYOUT_USD}&status={STATUS}&offer={OFFER_NAME}';
    }
}
