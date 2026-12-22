<?php

/*
| Görev duvarı (offerwall) kayıt bağlantıları.
|
| Script ücretsiz dağıtılır. Site sahibi bir ağa henüz kayıtlı değilse kurulumda ve
| Yönetim → Offerwall Ağları sayfasında bu bağlantılar "Hesap aç" olarak gösterilir.
| 'referral' => true olan bağlantılar GörevKit geliştiricisinin referans bağlantısıdır ve
| sitede bu açıkça yazılır.
|
| Script yalnız CPX Research ile gelir. Başka bir ağ eklemek isterseniz ilgili ağın 'signup' adresini değiştirip
| 'referral' değerini true yapmanız yeterlidir. Anahtar (cpx, lootably...) Yönetim'deki
| ağın kısa adıyla (slug) aynı olmalıdır.
*/

return [
    // Scriptin adı (kurulum sihirbazı, yönetim paneli alt bilgisi). Sitenin kendi adı Site Ayarları'ndadır.
    'product' => 'GörevKit',

    // Yönetim paneline, site ilk anket kazancını aldıktan sonra çıkan kapatılabilir destek kutusu.
    // Boş bırakılırsa kutu hiç görünmez.
    'support' => [
        'url' => 'https://www.shopier.com/nedre/54547037',
        'price' => '49 TL',
    ],

    'networks' => [
        'cpx' => [
            'signup' => 'https://publisher.cpx-research.com/index.php?page=register&advertiser_id=1462',
            'referral' => true,
            'recommended' => true,
        ],
    ],
];
