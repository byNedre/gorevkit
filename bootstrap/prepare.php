<?php

/*
 * İlk açılışta .env yoksa .env.example'dan oluşturur ve uygulama anahtarı üretir.
 * Böylece alıcı komut satırı kullanmadan kurulum sihirbazına ulaşır.
 */
$base = dirname(__DIR__);
$env = $base.'/.env';
if (! file_exists($env) && file_exists($base.'/.env.example') && is_writable($base)) {
    $content = file_get_contents($base.'/.env.example');
    $key = 'base64:'.base64_encode(random_bytes(32));
    $content = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $content);
    file_put_contents($env, $content);
}
