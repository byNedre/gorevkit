<?php

/*
 * Lisans ve güncelleme ayarları (GörevKit geliştiricisi tarafından doldurulur, site sahibi değiştirmez).
 * server boş bırakılırsa lisans kontrolü tamamen kapalıdır (kendi sitende kullanırken).
 * public_key: lisans sunucusunun yönetim panelinde gösterilen imza anahtarı (base64).
 */
return [
    'server' => env('LICENSE_SERVER', ''),
    'public_key' => env('LICENSE_PUBLIC_KEY', ''),
    'product' => 'gorev-script',
    'grace_days' => 14,
];
