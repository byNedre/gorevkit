<?php

use App\Support\Settings;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('is_installed')) {
    function is_installed(): bool
    {
        return app()->runningUnitTests() || file_exists(storage_path('app/installed.lock'));
    }
}

if (! function_exists('money')) {
    /** Tutarı site para birimiyle yazar: 12,50 TL */
    function money($amount): string
    {
        $n = number_format((float) $amount, 2, ',', '.');
        $c = setting('currency', 'TL');

        return setting('currency_position') === 'before' ? $c.$n : $n.' '.$c;
    }
}

if (! function_exists('loc')) {
    /** Modeldeki _tr / _en alanından geçerli dile uygun olanı seçer. */
    function loc($model, string $field): ?string
    {
        $l = app()->getLocale();
        $v = $model->{$field.'_'.$l} ?? null;

        return $v ?: $model->{$field.'_tr'} ?? $model->{$field.'_en'} ?? null;
    }
}

if (! function_exists('asset_v')) {
    /** Sürüm eklenmiş varlık adresi: güncellemeden sonra tarayıcı eski CSS/JS'i önbellekten kullanmasın. */
    function asset_v(string $path): string
    {
        $f = public_path($path);

        return asset($path).'?v='.(is_file($f) ? filemtime($f) : \App\Services\LicenseService::version());
    }
}

if (! function_exists('partner_signup')) {
    /** Görev duvarı kayıt bağlantısı: ['url' => ..., 'referral' => bool, 'recommended' => bool] veya null. */
    function partner_signup(?string $slug): ?array
    {
        $p = config('partners.networks.'.$slug);
        if (! $p || empty($p['signup'])) {
            return null;
        }

        return ['url' => $p['signup'], 'referral' => (bool) ($p['referral'] ?? false), 'recommended' => (bool) ($p['recommended'] ?? false)];
    }
}
