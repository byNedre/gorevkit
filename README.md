# GörevKit · Sürüm 0.5.5

> **İndirme:** Hazır kurulum paketi [Releases](https://github.com/byNedre/gorevkit/releases/latest) sayfasındaki `gorevkit-v0.5.5.zip` dosyasıdır. "Code → Download ZIP" yalnız kaynak kodunu indirir, içinde kütüphaneler (`vendor`) olmadığı için hostinge doğrudan kurulmaz.
>
> **Kurulum rehberi:** [docs/kurulum-rehberi.pdf](docs/kurulum-rehberi.pdf)

Türkçe ve İngilizce, ücretsiz "görev yap kazan" scripti. Tek sitede üç alan:

- **Görev yapan:** görev listesi (platform filtresi), görevi 60 dk üzerine alma, kişiye özel yorum metni, ekran görüntüsüyle kanıt, cüzdan, çekim, anketler (CPX Research), arkadaş daveti.
- **Görev veren:** aynı hesapla "Görev Ver" moduna geçilir. Kampanya sihirbazı (platform → tür → bağlantı → adet → fiyat → hedefleme), kanıt onayı/reddi (toplu onay), havale ile bakiye yükleme bildirimi, kalan bütçenin iadesi.
- **Yönetim:** genel bakış ve kasa durumu, kullanıcılar (bakiye düzeltme, yasaklama, güven puanı), kampanya onayı, kanıt denetimi, güvenlik işaretleri, destek biletleri, çekim ve bakiye yükleme kuyrukları, hesap defteri, platform ve görev türleri, offerwall ağları, ödül ayarları, duyurular, çeviri editörü, site ayarları, güncellemeler, işlem kayıtları.

### 0.3.2: menü, anket/oyun vitrini, yeni sayfalar

Üst menü (Nasıl çalışır, Anket ve Oyunlar, Kazanç hesapla, Görev ver, SSS, İletişim). Ana sayfada anket ve oyunları öne çıkaran bölüm ve örnek teklif ön izlemeleri (panelden düzenlenir, "örnek" olarak etiketlidir), kazanç hesaplayıcı. Adım adım "Nasıl çalışır?" sayfası (/nasil-calisir), iletişim formu (/contact, mesajlar Yönetim → İletişim Mesajları'na düşer), yenilenmiş giriş ve kayıt sayfaları. CSS/JS dosyaları sürüm etiketiyle yüklenir, güncellemeden sonra tarayıcı eski tasarımı göstermez.

### 0.3.1: canlı ana sayfa

Üstte kayan bant (gerçek son kazançlar, yeni görevler, çekim yöntemleri), değişen başlık yazısı, dönen bildirim kartı, sayan sayaçlar, açık görev vitrini, kazanç yolları, haftanın liderleri, çekim yöntemleri, SSS ve görev veren bandı. Ayarlar: Yönetim → Site Ayarları → Ana sayfa. Yeni sitede küçük sayılar (ör. 4 üye) otomatik gizlenir, yerine site avantajları görünür. Sahte sayı veya sahte kazanç gösterilmez.

### 0.3 ile gelenler (hepsi Yönetim → Topluluk ve Oyunlar'dan aç/kapa)

- **Ekipler ve sohbet:** ana sohbet odası, platform ekipleri (karşılıklı takip için, bağlantıya izin verilir), seviyeyle açılan ekip. Mesaj için en az onaylı görev şartı, yavaş mod, yönetici susturma ve mesaj silme.
- **Canlı kazanç akışı:** ana sayfada ve panelde son kazançlar (adlar kısmen gizli).
- **Rozetler ve Şampiyon Tacı:** görev, seri, seviye, davet, anket ve çekim sayısına göre 11 hazır rozet (panelden eklenir/değiştirilir). Haftalık liderlik birincisinin adının yanında bir hafta 👑.
- **Bağlı sosyal hesaplar:** üye Instagram/TikTok vb. kullanıcı adını ekler; görev veren "hesap gerekli" seçerse görevi yalnız hesabı bağlı üyeler alır ve kanıtta hesap adı görünür.
- **Referans bonusu:** davet edilen N görev bitirince ikisine de bonus (aynı IP'ye ödenmez).
- **Şans çarkı ve Haftalık Altın Çekiliş (varsayılan KAPALI):** görev yaptıkça anahtar, çark para/anahtar/kalkan/bilet verir; biletlerle haftalık çekiliş. ⚠ Türkiye'de şans oyunları mevzuatına (Milli Piyango İdaresi izni) takılabilir; açmadan önce hukukçuya danışın, sorumluluk site sahibindedir.
- **Şato:** karakter (avatar), görevlerden altın, evcil hayvan marketi, haftalık şato yarışı (kazanan şatonun üyelerine ödül), boss etkinlikleri (hasara göre ödül havuzu paylaşılır).
- **Mobil uygulama (PWA):** site telefona uygulama gibi yüklenir, ana ekranda simgesi olur.

### 0.2 ile gelenler

- **Hesap:** şifre sıfırlama e-postası, e-posta doğrulama (isteğe bağlı zorunlu), SMS ile telefon doğrulama (Netgsm veya herhangi bir HTTP SMS servisi), SMTP ayarları panelden, test e-postası.
- **Elde tutma:** günlük giriş serisi (7 günlük ödül döngüsü, 30. gün bonusu, aylık seri koruma hakkı), günlük hedefler ve hedef sandığı, seviye başına offerwall bonusu, haftalık liderlik tablosu ve otomatik ödül, başlangıç rehberi ödülü.
- **Kartla ödeme:** PayTR iFrame ile görev veren bakiye yükleme (komisyon yansıtma, test modu). Havale bildirimi isteğe bağlı açık kalır.
- **Dolandırıcılık:** cihaz parmak izi (aynı cihazda birden çok hesap), VPN/proxy kontrolü (proxycheck.io), çok hızlı kanıt ve aynı görselin tekrar gönderilmesi, 0–100 güven puanı. Düşük puanlıların kanıtları otomatik onaylanmaz ve para çekemez.
- **Destek ve bildirim:** destek bileti, "kazancım gelmedi" formu (yönetici kullanıcının postback kayıtlarını aynı ekranda görür), site içi bildirim zili, Telegram ile yönetici uyarıları ve yeni görevlerin kanalda duyurulması.
- **Site sahibi için:** logo ve favicon yükleme, demo modu, kurulumda ve yönetim panelinde anket duvarı hesabı açma rehberi.

## Lisans

GörevKit'i kişisel ve ticari sitelerinizde ücretsiz kullanabilir, değiştirebilir ve ücretsiz paylaşabilirsiniz; scriptin kendisini satmak yasaktır. Koşulların tamamı [LICENSE.md](LICENSE.md) dosyasında. Pakette bulunan üçüncü taraf kütüphaneler kendi lisanslarına tabidir.

## Sunucu gereksinimleri

- PHP 8.3 veya üstü (pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, fileinfo, curl)
- MySQL 5.7+ / MariaDB 10.3+
- Apache (mod_rewrite) veya LiteSpeed. Paylaşımlı hosting yeterli. Redis, SSH, Composer gerekmez; exec, symlink gibi işlevler kapalı olabilir, 128 MB bellek ve 30 sn süre sınırı yeterlidir.
- PHP sürümü düşükse ya da eklenti eksikse site açılınca hangi ayarın yapılacağını anlatan bir sayfa çıkar (cPanel → "Select PHP Version" / "MultiPHP Manager").

## Kurulum (komut satırı gerekmez)

1. Zip dosyasını hosting'e yükleyip açın.
   - Alan adının kök dizinini `public/` klasörüne ayarlayabiliyorsanız öyle yapın (en güvenlisi).
   - Ayarlayamıyorsanız dosyaları doğrudan `public_html` içine açın; kökteki `.htaccess` istekleri `public/`'e yönlendirir.
   - Bir alt klasöre de kurulabilir (ör. `public_html/gorev` → `siteniz.com/gorev`). Adresler otomatik doğru hesaplanır.
   - Zip'i cPanel Dosya Yöneticisi'nde "Extract" ile açın. Açtıktan sonra `gorevkit` klasörünün **içindekileri** `public_html`'e taşıyın (ya da klasörü istediğiniz adla bırakıp alt klasör kurulumu yapın). Gizli dosyaları (`.htaccess`, `.env.example`) taşımayı unutmayın: Dosya Yöneticisi → Ayarlar → "Gizli dosyaları göster".
2. cPanel → MySQL Veritabanları'ndan bir veritabanı ve kullanıcı oluşturun.
3. Sitenizi tarayıcıda açın. Kurulum sihirbazı (`/install`) açılır: sunucu kontrolü, veritabanı bilgileri, site adı, varsayılan dil, para birimi ve yönetici hesabı.
   "Örnek kampanyaları yükle" seçilirse demo hesaplar gelir: `uye` / `demo1234`, `reklamveren` / `demo1234`.
4. Kurulum bitince `/login`'den yönetici hesabıyla girin, **Site Ayarları**'nı doldurun (banka bilgileri, komisyon, çekim alt sınırları, sayfalar).
5. cPanel → Cron Jobs: 5 dakikada bir çalışan şu komutu ekleyin (adres Genel Bakış sayfasında yazar):
   `wget -q -O /dev/null https://siteniz.com/cron/ANAHTAR`
   Sunucuda wget yoksa: `curl -s https://siteniz.com/cron/ANAHTAR > /dev/null`
   Cron kurulmasa da site ziyaret edildikçe bakım işleri (süresi dolan görevler, otomatik onay) çalışır.

`storage/` ve `bootstrap/cache/` klasörleri yazılabilir olmalı (755, gerekirse 775).

## Servisleri bağlama

- **E-posta:** Site Ayarları → E-posta (SMTP). Hosting panelinde bir e-posta hesabı açıp bilgilerini girin, "test e-postası gönder" ile deneyin.
- **SMS:** Site Ayarları → SMS. Netgsm için kullanıcı kodu, şifre ve onaylı SMS başlığı. Başka bir firma için `{phone}` ve `{message}` içeren HTTP adresi. "Test" seçeneği SMS göndermeden kodu günlüğe yazar.
- **PayTR:** Site Ayarları → Kartla ödeme. Mağaza no, anahtar ve tuz (salt) girin. PayTR mağaza panelinde Bildirim URL olarak ayarlarda yazan adresi (`https://siteniz.com/payment/paytr/callback`) kaydedin. Önce test moduyla deneyin.
- **Shopier:** Site Ayarları → Kartla ödeme → "Shopier" seçin. Shopier panelinden bir Kişisel Erişim Anahtarı (PAT) oluşturup girin, kaydedin, sonra "Bildirimi Shopier'e kaydet" butonuna basın. Shopier'de tutarı serbest ödeme linki olmadığı için her yüklemede mağazanızda tek adetlik bir dijital ürün açılır; ödeme gelince bakiye eklenir, sipariş "teslim edildi" işaretlenir ve ürün silinir. Bildirim kaçarsa ödemeler bakım görevinde (cron) ve kullanıcının "Ödemeyi kontrol et" butonuyla yakalanır. Bakiye/kredi satışının Shopier kurallarına uygun olduğunu Shopier'e sorarak teyit edin.
- **Telegram:** @BotFather ile bot açın, anahtarını girin. Yönetici sohbet numarasına çekim, ödeme, bilet ve kampanya uyarıları gider; kanal adı girilirse yeni görevler orada duyurulur (bot kanalda yönetici olmalı).
- **VPN kontrolü:** Güvenlik sayfasından proxycheck.io seçin. Anahtarsız günde 100 sorgu, ücretsiz anahtarla 1.000.

## Anketler (CPX Research) bağlama

Sitenin asıl gelir kaynağı CPX Research anketleridir: üye anket tamamladıkça CPX size öder, siz de bir payını üyeye verirsiniz. CPX'e yayıncı olarak başvurun, onaylanınca **Yönetim → Offerwall Ağları**'ndan bağlayın.

Henüz hesabınız yoksa kurulum sihirbazında, yönetim ana sayfasında ve Offerwall Ağları sayfasında "Yayıncı hesabı aç" bağlantısı çıkar. CPX Research bağlantısı **script geliştiricisinin referans bağlantısıdır**: bu bağlantıyla kayıt olursanız geliştirici CPX'ten komisyon alabilir. Scriptin ücretsiz dağıtılabilmesini sağlayan budur; bu durum sitede de açıkça yazar.



| Ağ | Gerekenler | Postback |
|---|---|---|
| CPX Research | App ID, güvenlik anahtarı (secure hash) | Panelde gösterilen adres. `hash = md5(trans_id-anahtar)`, status 1 = kazanç, 2 = iptal |

Kullanıcıya verilen tutar = ağın ödediği USD × kur × kullanıcı payı (%). Aynı işlem numarası iki kez yazılmaz; geri alma (chargeback) bakiyeyi eksiye düşürebilir ve eksi bakiyede çekim kilitlenir.
CPX formülü CPX dokümanına göre yazıldı; canlıya almadan önce CPX'in test postback aracıyla deneyin.

## Para akışı kuralları

- Bakiye yalnızca **hesap defteri** (`ledger_entries`) satırıyla değişir; yönetici düzeltmeleri de gerekçesiyle deftere yazılır. Kullanıcı sayfasında defter ile bakiye uyuşmazsa uyarı çıkar.
- Kampanya oluşturulurken adet × birim fiyat reklam bakiyesinden düşülür. Görev yapana birim fiyat − site komisyonu (varsayılan %30) gider.
- Kampanya kapatılınca dağıtılmamış kota iade edilir; kapandıktan sonra reddedilen kanıtların ücreti de iade edilir.
- Kota veritabanı kilidiyle ayrılır, aynı görev kotadan fazla dağıtılmaz. Kullanıcı aynı anda en fazla 3 görev tutar.
- Çekim talebinde tutar hemen bakiyeden düşer; reddedilirse iade edilir. "Reklam bakiyesine aktar" anında çalışır ve ayarlanabilir bonus verir.
- Referans: davet edilenin ilk N gün kazancının %X'i site tarafından ödenir; aynı IP'den gelen davetlere ödenmez.

## Dil

Arayüz metinleri `lang/en.json` içinde (kaynak dil Türkçe). Yönetim → Çeviriler'den her metin değiştirilebilir; değişiklikler `storage/app/lang/` altına yazılır ve güncellemelerde korunur. Varsayılan dil Site Ayarları'ndan seçilir, kullanıcı üst menüden değiştirir.

## Güncellemeler

Yeni sürümü indirip dosyaları sitenizin üzerine yükleyin (`.env`, `storage/` ve `public/uploads/` klasörlerine dokunmayın). Tablolar ilk ziyarette otomatik güncellenir, komut satırı gerekmez.

## Demo sitesi

Tanıtım için bir demo kurmak isterseniz kurulumda "Örnek kampanyaları yükle"yi seçin ve `.env` dosyasına `DEMO_MODE=true` ekleyin. Demo modunda:

- Giriş sayfasında görev yapan, görev veren ve yönetici olarak tek tıkla giriş düğmeleri çıkar (`uye`, `reklamveren`, `yonetici`; şifre `demo1234`).
- Site ayarları, kullanıcı düzenleme, çeviriler, şifre ve e-posta değişikliği, kartla ödeme gibi işlemler kapalıdır. Görev alma, kanıt gönderme, onaylama ve çekim talebi denenebilir.
- Veriler her gün sıfırlanır (cron varsa `php artisan demo:reset` gece 04:00'te, yoksa ziyaretle tetiklenen bakımda günde bir). Site adı, logo ve renk korunur.

## Geliştirici notları

- Laravel 13, Blade + Bootstrap 5 (derleme adımı yok, dosyalar `public/assets`'te).
- İş mantığı `app/Services` (WalletService, TaskService, CampaignService, WithdrawalService, RewardService, FraudService, PaytrService, SmsService, TelegramService, LicenseService, UpdateService, CommunityService) ve `app/Offerwalls` altında. Yeni offerwall: `Driver` arayüzünü uygulayan bir sınıf + `OfferwallManager::DRIVERS`.
- Testler: `php artisan test` (SQLite bellek içi). Kuyruk/Redis kullanılmaz; bakım işleri `tasks:maintain` komutu, `/cron/{anahtar}` adresi veya ziyaret tetikleyicisiyle çalışır.

## Güncelleme (0.2 → 0.3)

Panelden tek tıkla güncelleme ya da yeni dosyaları eskilerin üstüne yükleyip (`.env`, `storage/` ve `public/uploads/` korunur) siteyi açmak yeterli; yeni tablolar otomatik oluşur.

## Sürüm 0.5.5

- Kullanım lisansı eklendi (`LICENSE.md`). Script ücretsiz kullanılabilir ve değiştirilebilir, satılamaz.

## Sürüm 0.5.4

- Varsayılan görev türlerinden ücret karşılığı yorum/puan (Google Haritalar yorumu, uygulama mağazası yorumu) ve "organik hit" çıkarıldı; Google, uygulama mağazaları ve tüketici mevzuatı bunları yasaklıyor. Kurulu sitelerde bu türler yeni kampanyalara kapatılır, açık kampanyalar etkilenmez. Yeni örnek: "Siteyi ziyaret et".
- Örnek kampanyalar güncellendi.

## Sürüm 0.5.3

- Paylaşımlı hosting iyileştirmeleri: alt klasöre kurulum düzeldi (önceden 404 veriyordu), eski PHP ya da eksik eklentide anlaşılır uyarı sayfası, kurulumda demo hesapla aynı kullanıcı adı seçilince oluşan hata giderildi, mod_rewrite kapalı olsa bile uygulama klasörleri tarayıcıya kapalı.
- Scriptin adı **GörevKit** oldu (kurulum sihirbazı, yönetim paneli alt bilgisi). Sitenizin kendi adı Site Ayarları'ndaki gibi kalır.
- Site anketten ilk kazancını aldıktan sonra yönetim ana sayfasında küçük bir "geliştiriciye destek ol" kutusu çıkar (yalnız yönetici görür, "Kapat" ile bir daha görünmez). Kutuyu tamamen kaldırmak için `config/partners.php` içinde `support.url` değerini boş bırakın.

## Sürüm 0.5.2

- **Shopier ile kartla bakiye yükleme** (PayTR ve iyzico'nun yanına üçüncü seçenek). Şirketi olmayan site sahipleri için. Ayrıntı "Servisleri bağlama" bölümünde.

## Sürüm 0.5.1

- Yalnız CPX Research: Lootably, BitLabs ve AdGem hazır kayıtlardan, kurulumdan ve panelden kaldırıldı (kullanılmamışsa güncellemede silinir). "Anket ve Oyunlar" her yerde "Anketler" oldu; ana sayfa, nasıl çalışır ve kazanç hesaplayıcı anketlere göre yeniden yazıldı.

## Sürüm 0.5.0

- Script artık ücretsiz dağıtılıyor; lisans kontrolü kapalı.
- Anketler öne çıktı: üye panelinde en üstte "Anket doldur, hemen kazan" vitrini, menüde Anket ve Oyunlar ikinci sırada.
- Anket duvarı hesabı açma rehberi: kurulum sihirbazında, yönetim ana sayfasında (açık anket duvarı yoksa) ve Offerwall Ağları sayfasında. Kayıt bağlantıları `config/partners.php` dosyasında.

## Sürüm 0.4.1

- Düzeltme: service worker adresi `/service-worker` oldu. Nginx kullanan sunucular (CloudPanel, Plesk vb.) `.js` adreslerini statik dosya sanıp 404 veriyordu, bu yüzden uygulama yükleme ve bildirimler çalışmıyordu.

## Sürüm 0.4.0

- **iyzico ile kartla ödeme.** Site Ayarları → Kartla ödeme bölümünden PayTR veya iyzico seçilir. iyzico için API key ve secret key yeterli, dönüş adresi otomatik gönderilir. Test için "sandbox" anahtarı açık bırakılır.
- **Tarayıcı bildirimleri (Web Push).** Site Ayarları → Tarayıcı bildirimleri. Ek hesap gerekmez, anahtarlar otomatik oluşur. Üye "Bildirimleri aç" dediğinde onay, ödeme, destek yanıtı gibi tüm site bildirimleri telefonuna/bilgisayarına da gider. İsteğe bağlı: yeni kampanya duyurusu (en fazla 30 dakikada bir). Site HTTPS olmalı.
- **Otomatik görev kontrolü (anında onay).** Site Ayarları → Otomatik görev kontrolü.
  - YouTube abone ol / video beğen: Google Cloud'da OAuth istemcisi + YouTube Data API v3. Üye YouTube hesabını bir kez bağlar (salt okunur izin). 100'den fazla kullanıcı için Google'ın uygulama doğrulaması gerekir.
  - Telegram kanala katıl: mevcut Telegram botu kullanılır; @BotFather'da /setdomain ile alan adı tanımlanır, görev veren botu kanalına yönetici ekler. Yalnız herkese açık kanallar (t.me/kanal).
  - Instagram, TikTok ve X bu sorgu için resmi API sunmadığından ekran görüntüsüyle devam eder.
  - Bir YouTube/Telegram hesabı yalnız bir üyeye bağlanabilir; deneme olursa dolandırıcılık kaydı düşer.

## Sürüm 0.3.3

- Panel teması yenilendi: siteye gömülü Nunito yazı tipi (Türkçe karakterli, dış bağlantı yok), yuvarlak kartlar, renkli menü simgeleri, karşılama kartı, renkli istatistik kutuları, seviye/XP çubuğu.
- "Kasaba" bölümünün adı **Şato** oldu. Yeni adres `/sato`; eski `/town` adresi kalıcı olarak `/sato`'ya yönlenir.

## Bu sürümde olmayanlar

Mağazalarda yayımlanan yerel mobil uygulama (PWA var). Instagram, TikTok ve X görevlerinin otomatik kontrolü (resmi yolu yok).
