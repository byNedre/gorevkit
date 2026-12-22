<?php

namespace App\Services;

/** Panelde seçilen kart ödeme sağlayıcısını döner (PayTR, iyzico veya Shopier). */
class CardPayments
{
    public const GATEWAYS = ['paytr' => 'PayTR', 'iyzico' => 'iyzico', 'shopier' => 'Shopier'];

    public static function gateway(): string
    {
        $g = (string) setting('card_gateway', 'paytr');

        return array_key_exists($g, self::GATEWAYS) ? $g : 'paytr';
    }

    public static function active(): PaytrService|IyzicoService|ShopierService
    {
        return match (self::gateway()) {
            'iyzico' => app(IyzicoService::class),
            'shopier' => app(ShopierService::class),
            default => app(PaytrService::class),
        };
    }
}
