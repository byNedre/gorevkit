@extends('layouts.app')
@section('title', __('Site Ayarları'))
@section('content')
@php $labels = ['bank' => __('Banka havalesi'), 'papara' => 'Papara', 'google_play' => __('Google Play kodu'), 'app_store' => __('App Store kodu'), 'steam' => __('Steam kodu'), 'playstation' => __('PlayStation kodu'), 'ad_balance' => __('Reklam bakiyesine aktarım')]; @endphp
<form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
@csrf
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Genel') }}</h2>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">{{ __('Site adı') }}</label><input name="site_name" value="{{ $s['site_name'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Slogan') }}</label><input name="site_tagline" value="{{ $s['site_tagline'] }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Varsayılan dil') }}</label><select name="default_locale" class="form-select">@foreach ($locales as $c => $l)<option value="{{ $c }}" @selected($s['default_locale'] === $c)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Para birimi') }}</label><input name="currency" value="{{ $s['currency'] }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Birim konumu') }}</label><select name="currency_position" class="form-select"><option value="after" @selected($s['currency_position'] === 'after')>10 TL</option><option value="before" @selected($s['currency_position'] === 'before')>$10</option></select></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Ana renk') }}</label><input type="color" name="primary_color" value="{{ $s['primary_color'] }}" class="form-control form-control-color w-100"></div>
                <div class="col-md-8"><label class="form-label small">{{ __('Alt bilgi metni') }}</label><input name="footer_text" value="{{ $s['footer_text'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Logo (PNG, JPG, WEBP, en çok 1 MB)') }}</label>
                    @if ($s['logo_path'])<div class="mb-1"><img src="{{ asset($s['logo_path']) }}" class="site-logo border rounded p-1"> <label class="small ms-2"><input type="checkbox" name="remove_logo" value="1"> {{ __('Kaldır') }}</label></div>@endif
                    <input type="file" name="logo" accept="image/*" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Favicon (PNG, ICO)') }}</label>
                    @if ($s['favicon_path'])<div class="mb-1"><img src="{{ asset($s['favicon_path']) }}" width="24" height="24"> <label class="small ms-2"><input type="checkbox" name="remove_favicon" value="1"> {{ __('Kaldır') }}</label></div>@endif
                    <input type="file" name="favicon" accept="image/png,image/x-icon" class="form-control form-control-sm"></div>
            </div>
            <div class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="registration_open" value="1" @checked($s['registration_open'] === '1') id="ro"><label for="ro" class="form-check-label">{{ __('Yeni üye kaydı açık') }}</label></div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Ana sayfa') }}</h2>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="home_ticker" value="1" @checked($s['home_ticker'] === '1') id="ht"><label for="ht" class="form-check-label">{{ __('Üstte kayan bant (son kazançlar, yeni görevler, çekim yöntemleri)') }}</label></div>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="home_show_leaders" value="1" @checked($s['home_show_leaders'] === '1') id="hl"><label for="hl" class="form-check-label">{{ __('Bu haftanın liderlerini göster') }}</label></div>
            <div class="form-check form-switch mb-2"><input type="checkbox" class="form-check-input" name="home_faq" value="1" @checked($s['home_faq'] === '1') id="hf"><label for="hf" class="form-check-label">{{ __('Sık sorulan sorular bölümü') }}</label></div>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">{{ __('Site istatistikleri') }}</label><select name="home_stats_mode" class="form-select">
                    <option value="auto" @selected($s['home_stats_mode'] === 'auto')>{{ __('Otomatik: sayılar büyüyünce göster') }}</option>
                    <option value="show" @selected($s['home_stats_mode'] === 'show')>{{ __('Her zaman göster') }}</option>
                    <option value="hide" @selected($s['home_stats_mode'] === 'hide')>{{ __('Gösterme') }}</option></select>
                    <div class="form-text">{{ __('Otomatikte 100 üye, 100 görev, 1.000 ödeme ve 5 kampanyanın altındaki sayılar yerine site avantajları görünür.') }}</div></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Değişen başlık yazıları (her satıra bir tane)') }}</label><textarea name="home_rotating_words" rows="4" class="form-control form-control-sm" placeholder="{{ __('Boş bırakılırsa açık görevlerden otomatik oluşur') }}">{{ $s['home_rotating_words'] }}</textarea></div>
                <div class="col-12"><div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="home_offer_samples_show" value="1" @checked($s['home_offer_samples_show'] === '1') id="hos"><label for="hos" class="form-check-label">{{ __('Örnek anket ön izlemelerini göster') }}</label></div>
                    <textarea name="home_offer_samples" rows="4" class="form-control form-control-sm font-monospace mt-1" placeholder="survey | {{ __('Alışveriş alışkanlıkları anketi') }} | 12 dk | 6 – 15 TL">{{ $s['home_offer_samples'] }}</textarea>
                    <div class="form-text">{{ __('Her satıra: survey | başlık | süre | ödül. Boş bırakılırsa hazır örnekler görünür. Ana sayfada "örnek" olarak etiketlenir.') }}</div></div>
                <div class="col-12"><label class="form-label small fw-semibold mb-0">{{ __('Kazanç hesaplayıcı ortalamaları') }}</label><div class="form-text mt-0">{{ __('Görev ortalaması, yayındaki kampanyalardan otomatik hesaplanır; kampanya yoksa buradaki değer kullanılır.') }}</div></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Görev başı') }}</label><input type="number" step="0.01" min="0" name="calc_task_reward" value="{{ $s['calc_task_reward'] }}" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Anket başı') }}</label><input type="number" step="0.01" min="0" name="calc_survey_reward" value="{{ $s['calc_survey_reward'] }}" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label small fw-semibold mb-0">{{ __('İletişim sayfası') }}</label></div>
                <div class="col-md-4"><label class="form-label small">{{ __('E-posta') }}</label><input type="email" name="contact_email" value="{{ $s['contact_email'] }}" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Telegram kullanıcı adı') }}</label><input name="contact_telegram" value="{{ $s['contact_telegram'] }}" class="form-control form-control-sm" placeholder="@destek"></div>
                <div class="col-md-4"><label class="form-label small">WhatsApp</label><input name="contact_whatsapp" value="{{ $s['contact_whatsapp'] }}" class="form-control form-control-sm" placeholder="+90 5xx xxx xx xx"></div>
            </div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Görev kuralları') }}</h2>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">{{ __('Site komisyonu %') }}</label><input type="number" step="0.01" name="commission_percent" value="{{ $s['commission_percent'] }}" class="form-control"><div class="form-text">{{ __('Görev verenin ödediğinden site payı. Yalnızca yeni kampanyalara uygulanır.') }}</div></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Görevi üzerine alma süresi (dk)') }}</label><input type="number" name="claim_minutes" value="{{ $s['claim_minutes'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Otomatik onay süresi (saat, 0 = kapalı)') }}</label><input type="number" name="auto_approve_hours" value="{{ $s['auto_approve_hours'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Kampanya en az adet') }}</label><input type="number" name="min_campaign_quantity" value="{{ $s['min_campaign_quantity'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Referans payı %') }}</label><input type="number" step="0.01" name="referral_percent" value="{{ $s['referral_percent'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Referans süresi (gün, 0 = ömür boyu)') }}</label><input type="number" name="referral_days" value="{{ $s['referral_days'] }}" class="form-control"></div>
            </div>
            <div class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="advertiser_review" value="1" @checked($s['advertiser_review'] === '1') id="ar"><label for="ar" class="form-check-label">{{ __('Görev veren kanıtları kendisi onaylayabilir') }}</label></div>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="campaign_auto_approve" value="1" @checked($s['campaign_auto_approve'] === '1') id="ca"><label for="ca" class="form-check-label">{{ __('Yeni kampanyalar yönetici onayı olmadan yayına girsin') }}</label></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Çekim yöntemleri') }}</h2>
            <table class="table table-sm small mb-2">
                <thead><tr><th>{{ __('Yöntem') }}</th><th>{{ __('Açık') }}</th><th>{{ __('En az tutar') }}</th></tr></thead>
                @foreach ($methods as $k => $m)
                    <tr><td><i class="bi {{ $m['icon'] }}"></i> {{ $labels[$k] }}</td>
                        <td><input type="checkbox" class="form-check-input" name="wd_{{ $k }}_enabled" value="1" @checked($s["wd_{$k}_enabled"] === '1')></td>
                        <td><input type="number" step="0.01" name="wd_{{ $k }}_min" value="{{ $s["wd_{$k}_min"] }}" class="form-control form-control-sm" style="width:110px"></td></tr>
                @endforeach
            </table>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">{{ __('Reklam bakiyesine aktarım bonusu %') }}</label><input type="number" step="0.01" name="wd_ad_balance_bonus" value="{{ $s['wd_ad_balance_bonus'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Günlük en fazla çekim talebi') }}</label><input type="number" name="max_daily_withdrawals" value="{{ $s['max_daily_withdrawals'] }}" class="form-control"></div>
            </div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Kartla ödeme') }}</h2>
            <label class="form-label small">{{ __('Kullanılacak ödeme kuruluşu') }}</label>
            <select name="card_gateway" class="form-select mb-3" style="max-width:260px">
                <option value="paytr" @selected(($s['card_gateway'] ?? 'paytr') === 'paytr')>PayTR</option>
                <option value="iyzico" @selected(($s['card_gateway'] ?? 'paytr') === 'iyzico')>iyzico</option>
                <option value="shopier" @selected(($s['card_gateway'] ?? 'paytr') === 'shopier')>Shopier</option>
            </select>
            <h3 class="h6 fw-semibold mt-2">PayTR</h3>
            <p class="small text-muted">{{ __('PayTR mağaza panelinde Bildirim URL olarak şunu girin:') }} <code class="user-select-all">{{ route('paytr.callback') }}</code></p>
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label small">{{ __('Mağaza no') }}</label><input name="paytr_merchant_id" value="{{ $s['paytr_merchant_id'] }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small">Merchant key</label><input type="password" name="paytr_merchant_key" class="form-control" placeholder="{{ $s['paytr_merchant_key'] ? '••••••' : '' }}"></div>
                <div class="col-md-4"><label class="form-label small">Merchant salt</label><input type="password" name="paytr_merchant_salt" class="form-control" placeholder="{{ $s['paytr_merchant_salt'] ? '••••••' : '' }}"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Kart komisyonu (kullanıcıya yansıtılır) %') }}</label><input name="card_fee_percent" value="{{ $s['card_fee_percent'] }}" class="form-control"></div>
            </div>
            <div class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="paytr_enabled" value="1" @checked($s['paytr_enabled'] === '1') id="pe"><label for="pe" class="form-check-label">{{ __('Kartla ödeme açık') }}</label></div>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="paytr_test_mode" value="1" @checked($s['paytr_test_mode'] === '1') id="pt"><label for="pt" class="form-check-label">{{ __('Test modu') }}</label></div>
            <hr>
            <h3 class="h6 fw-semibold">iyzico</h3>
            <p class="small text-muted">{{ __('API anahtarlarını iyzico üye işyeri panelinden (Ayarlar → Firma Ayarları) alın. Ödeme sonrası dönüş adresi otomatik gönderilir:') }} <code class="user-select-all">{{ route('iyzico.callback') }}</code></p>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">API key</label><input name="iyzico_api_key" value="{{ $s['iyzico_api_key'] ?? '' }}" class="form-control" autocomplete="off"></div>
                <div class="col-md-6"><label class="form-label small">Secret key</label><input type="password" name="iyzico_secret_key" class="form-control" autocomplete="new-password" placeholder="{{ ($s['iyzico_secret_key'] ?? '') ? '••••••' : '' }}"></div>
            </div>
            <div class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="iyzico_enabled" value="1" @checked(($s['iyzico_enabled'] ?? '0') === '1') id="ie"><label for="ie" class="form-check-label">{{ __('iyzico açık') }}</label></div>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="iyzico_sandbox" value="1" @checked(($s['iyzico_sandbox'] ?? '1') === '1') id="isb"><label for="isb" class="form-check-label">{{ __('Test ortamı (sandbox)') }}</label></div>
            <hr>
            <h3 class="h6 fw-semibold">Shopier</h3>
            <p class="small text-muted">{{ __('Şirketi olmayanlar için de uygundur. Shopier panelinin API erişimi bölümünden bir Kişisel Erişim Anahtarı (PAT) oluşturun; ürün, sipariş ve webhook izinlerini verin. Her yüklemede Shopier mağazanızda tek seferlik bir dijital ürün açılır ve ödeyince otomatik silinir.') }}</p>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">{{ __('Kişisel erişim anahtarı (PAT)') }}</label><input type="password" name="shopier_pat" class="form-control" autocomplete="new-password" placeholder="{{ ($s['shopier_pat'] ?? '') ? '••••••' : '' }}"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Webhook anahtarı (isteğe bağlı)') }}</label><input type="password" name="shopier_webhook_token" class="form-control" autocomplete="new-password" placeholder="{{ ($s['shopier_webhook_token'] ?? '') ? '••••••' : __('Aşağıdaki butonla otomatik alınır') }}"></div>
            </div>
            <div class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="shopier_enabled" value="1" @checked(($s['shopier_enabled'] ?? '0') === '1') id="she"><label for="she" class="form-check-label">{{ __('Shopier açık') }}</label></div>
            <div class="small mt-2">
                @if ($s['shopier_webhook_token'] ?? '')
                    <span class="badge bg-success-subtle text-success"><i class="bi bi-check-circle"></i> {{ __('Sipariş bildirimi kayıtlı') }}</span>
                @else
                    <span class="badge bg-warning-subtle text-warning-emphasis">{{ __('Sipariş bildirimi kayıtlı değil') }}</span>
                @endif
                <button type="submit" form="shopierWebhookForm" class="btn btn-sm btn-light ms-1"><i class="bi bi-plug"></i> {{ __('Bildirimi Shopier\'e kaydet') }}</button>
                <div class="form-text">{{ __('Bildirim adresi:') }} <code class="user-select-all">{{ route('shopier.webhook') }}</code>. {{ __('Bildirim olmasa da ödemeler bakım görevinde ve kullanıcının "Ödemeyi kontrol et" butonunda kontrol edilir.') }}</div>
            </div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Tarayıcı bildirimleri') }}</h2>
            <p class="small text-muted mb-2">{{ __('Üyelere site kapalıyken bile telefon ve bilgisayarda bildirim gönderilir (onay, ödeme, destek yanıtı, yeni görev). Ek hesap veya ücret gerekmez; anahtarlar otomatik oluşturulur. Site HTTPS olmalıdır.') }}</p>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="webpush_enabled" value="1" @checked(($s['webpush_enabled'] ?? '0') === '1') id="wpe"><label for="wpe" class="form-check-label">{{ __('Tarayıcı bildirimleri açık') }}</label></div>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="webpush_new_campaign" value="1" @checked(($s['webpush_new_campaign'] ?? '0') === '1') id="wpn"><label for="wpn" class="form-check-label">{{ __('Yeni kampanya onaylanınca abonelere duyur') }}</label></div>
            @if (($s['webpush_enabled'] ?? '0') === '1')
                <div class="small text-muted mt-2">{{ __('Abone cihaz sayısı: :n', ['n' => \App\Models\PushSubscription::count()]) }}</div>
                <button type="submit" form="pushTestForm" class="btn btn-sm btn-light mt-2"><i class="bi bi-send"></i> {{ __('Kendime deneme bildirimi gönder') }}</button>
            @endif
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Bakiye yükleme (havale)') }}</h2>
            <div class="form-check form-switch mb-2"><input type="checkbox" class="form-check-input" name="bank_deposit_enabled" value="1" @checked($s['bank_deposit_enabled'] === '1') id="bde"><label for="bde" class="form-check-label">{{ __('Havale bildirimi açık') }}</label></div>
            <label class="form-label small">{{ __('Banka bilgileri') }}</label><textarea name="bank_info" rows="4" class="form-control mb-2">{{ $s['bank_info'] }}</textarea>
            <label class="form-label small">{{ __('En az yükleme tutarı') }}</label><input type="number" step="0.01" name="min_deposit" value="{{ $s['min_deposit'] }}" class="form-control">
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Sayfalar') }}</h2>
            @foreach (['page_terms' => __('Kullanım Şartları'), 'page_privacy' => __('Gizlilik / KVKK'), 'page_faq' => __('Sık Sorulan Sorular')] as $k => $l)
                <label class="form-label small">{{ $l }}</label><textarea name="{{ $k }}" rows="3" class="form-control mb-2">{{ $s[$k] ?? '' }}</textarea>
            @endforeach
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('E-posta (SMTP)') }}</h2>
            <p class="small text-muted">{{ __('Hosting panelinizde bir e-posta hesabı açıp bilgilerini girin. Şifre sıfırlama ve doğrulama e-postaları buradan gider.') }}</p>
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label small">{{ __('Gönderim yöntemi') }}</label><select name="mail_driver" class="form-select">@foreach (['log' => __('Kapalı (günlüğe yaz)'), 'smtp' => 'SMTP', 'sendmail' => 'Sendmail'] as $k => $l)<option value="{{ $k }}" @selected($s['mail_driver'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-5"><label class="form-label small">{{ __('SMTP sunucusu') }}</label><input name="smtp_host" value="{{ $s['smtp_host'] }}" class="form-control" placeholder="mail.siteniz.com"></div>
                <div class="col-md-3"><label class="form-label small">Port</label><input name="smtp_port" value="{{ $s['smtp_port'] }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Kullanıcı adı') }}</label><input name="smtp_username" value="{{ $s['smtp_username'] }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Şifre') }}</label><input type="password" name="smtp_password" class="form-control" placeholder="{{ $s['smtp_password'] ? '••••••' : '' }}"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Şifreleme') }}</label><select name="smtp_encryption" class="form-select">@foreach (['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => __('Yok')] as $k => $l)<option value="{{ $k }}" @selected($s['smtp_encryption'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Gönderen adresi') }}</label><input name="mail_from_address" value="{{ $s['mail_from_address'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Gönderen adı') }}</label><input name="mail_from_name" value="{{ $s['mail_from_name'] }}" class="form-control"></div>
            </div>
            <div class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="require_email_verification" value="1" @checked($s['require_email_verification'] === '1') id="rev"><label for="rev" class="form-check-label">{{ __('Üyeler e-postasını doğrulamadan panele giremesin') }}</label></div>
            <button type="submit" form="testmail" class="btn btn-sm btn-light mt-2">{{ __('Kaydettikten sonra test e-postası gönder') }}</button>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('SMS (telefon doğrulama)') }}</h2>
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label small">{{ __('Sağlayıcı') }}</label><select name="sms_provider" class="form-select">@foreach (['none' => __('Kapalı'), 'netgsm' => 'Netgsm', 'http' => __('Diğer (HTTP adresi)'), 'log' => __('Test (gerçek SMS gitmez)')] as $k => $l)<option value="{{ $k }}" @selected($s['sms_provider'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Kullanıcı kodu') }}</label><input name="sms_username" value="{{ $s['sms_username'] }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('Şifre') }}</label><input type="password" name="sms_password" class="form-control" placeholder="{{ $s['sms_password'] ? '••••••' : '' }}"></div>
                <div class="col-md-4"><label class="form-label small">{{ __('SMS başlığı') }}</label><input name="sms_header" value="{{ $s['sms_header'] }}" class="form-control"></div>
                <div class="col-md-8"><label class="form-label small">{{ __('HTTP adresi (Diğer için)') }}</label><input name="sms_http_url" value="{{ $s['sms_http_url'] }}" class="form-control" placeholder="https://api.saglayici.com/send?to={phone}&text={message}&key=..."></div>
            </div>
            <div class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="require_phone_for_withdraw" value="1" @checked($s['require_phone_for_withdraw'] === '1') id="rpw"><label for="rpw" class="form-check-label">{{ __('Para çekmek için telefon doğrulaması zorunlu') }}</label></div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold"><i class="bi bi-telegram"></i> Telegram</h2>
            <p class="small text-muted">{{ __('@BotFather ile bir bot oluşturun. Yönetici sohbet numarası, bildirimlerin geleceği kişi veya grup; kanal, yeni görevlerin duyurulacağı kanaldır (bot kanalda yönetici olmalı).') }}</p>
            <div class="row g-2">
                <div class="col-md-12"><label class="form-label small">{{ __('Bot anahtarı') }}</label><input type="password" name="telegram_bot_token" class="form-control" placeholder="{{ $s['telegram_bot_token'] ? '••••••' : '123456:ABC...' }}"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Yönetici sohbet numarası') }}</label><input name="telegram_admin_chat_id" value="{{ $s['telegram_admin_chat_id'] }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small">{{ __('Duyuru kanalı') }}</label><input name="telegram_channel_id" value="{{ $s['telegram_channel_id'] }}" class="form-control" placeholder="@kanaladi"></div>
            </div>
            <div class="small mt-2">
                @foreach (['tg_notify_withdrawal' => __('Yeni çekim talebi'), 'tg_notify_deposit' => __('Bakiye yükleme'), 'tg_notify_ticket' => __('Destek bileti'), 'tg_notify_campaign' => __('Onay bekleyen kampanya'), 'tg_channel_new_campaign' => __('Yeni görevleri kanalda duyur')] as $k => $l)
                    <label class="me-3"><input type="checkbox" class="form-check-input" name="{{ $k }}" value="1" @checked($s[$k] === '1')> {{ $l }}</label>
                @endforeach
            </div>
            <button type="submit" form="testtg" class="btn btn-sm btn-light mt-2">{{ __('Kaydettikten sonra test mesajı gönder') }}</button>
        </div>
        <div class="card p-4 mb-4" id="auto-verify">
            <h2 class="h6 fw-bold"><i class="bi bi-patch-check"></i> {{ __('Otomatik görev kontrolü') }}</h2>
            <p class="small text-muted">{{ __('Açık olduğunda üye hesabını bir kez bağlar, görevi yapınca "Yaptım, kontrol et" der; sistem sorgular ve kazancı anında öder. Instagram, TikTok ve X bu tür sorgu için resmi API sunmadığından ekran görüntüsüyle devam eder.') }}</p>
            <h3 class="h6 fw-semibold mt-2"><i class="bi bi-youtube text-danger"></i> {{ __('YouTube abone ol ve video beğen') }}</h3>
            <p class="small text-muted mb-2">{{ __('Google Cloud Console\'da proje açın, YouTube Data API v3\'ü etkinleştirin, OAuth istemcisi (Web uygulaması) oluşturun. Yetkili yönlendirme adresi:') }} <code class="user-select-all">{{ route('oauth.google.callback') }}</code></p>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">Client ID</label><input name="google_client_id" value="{{ $s['google_client_id'] ?? '' }}" class="form-control" autocomplete="off"></div>
                <div class="col-md-6"><label class="form-label small">Client secret</label><input type="password" name="google_client_secret" class="form-control" autocomplete="new-password" placeholder="{{ ($s['google_client_secret'] ?? '') ? '••••••' : '' }}"></div>
                <div class="col-md-12"><label class="form-label small">{{ __('API anahtarı (@kanal bağlantılarını çözmek için)') }}</label><input name="google_api_key" value="{{ $s['google_api_key'] ?? '' }}" class="form-control" autocomplete="off"></div>
            </div>
            <div class="form-check form-switch mt-2"><input type="checkbox" class="form-check-input" name="verify_youtube_enabled" value="1" @checked(($s['verify_youtube_enabled'] ?? '0') === '1') id="vye"><label for="vye" class="form-check-label">{{ __('YouTube otomatik kontrol açık') }}</label></div>
            <hr>
            <h3 class="h6 fw-semibold"><i class="bi bi-telegram text-info"></i> {{ __('Telegram kanala katıl') }}</h3>
            <p class="small text-muted mb-2">{{ __('Yukarıdaki Telegram botu kullanılır. @BotFather\'da /setdomain ile site alan adınızı bota tanımlayın. Görev veren, botu kanalına yönetici olarak eklemelidir.') }}</p>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">{{ __('Bot kullanıcı adı') }}</label><input name="telegram_bot_username" value="{{ $s['telegram_bot_username'] ?? '' }}" class="form-control" placeholder="@GorevSiteBot"></div>
            </div>
            <div class="form-check form-switch mt-2"><input type="checkbox" class="form-check-input" name="verify_telegram_enabled" value="1" @checked(($s['verify_telegram_enabled'] ?? '0') === '1') id="vte"><label for="vte" class="form-check-label">{{ __('Telegram otomatik kontrol açık') }}</label></div>
        </div>
        <div class="card p-4">
            <h2 class="h6 fw-bold">Cron</h2>
            <code class="small text-break">{{ url('/cron/'.$s['cron_token']) }}</code>
            <div class="form-check mt-2"><input type="checkbox" class="form-check-input" name="regen_cron" value="1" id="rc"><label for="rc" class="form-check-label small">{{ __('Yeni cron anahtarı üret') }}</label></div>
        </div>
    </div>
</div>
<button class="btn btn-brand btn-lg mt-4">{{ __('Ayarları kaydet') }}</button>
</form>
<form method="post" action="{{ route('admin.settings.testmail') }}" id="testmail">@csrf</form>
<form method="post" action="{{ route('admin.settings.testtelegram') }}" id="testtg">@csrf</form>
 <form method="post" action="{{ route('admin.settings.shopier') }}" id="shopierWebhookForm">@csrf</form>
<form id="pushTestForm" method="post" action="{{ route('admin.push.test') }}">@csrf</form>
@endsection
