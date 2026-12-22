@extends('layouts.guest')
@section('title', __('Nasıl çalışır?'))
@section('content')
<script>document.documentElement.classList.add('anim')</script>
@php
    $labels = \App\Http\Controllers\HomeController::methodLabels();
    $wdLines = collect($methods)->reject(fn ($m, $k) => $k === 'ad_balance')->map(fn ($m, $k) => $labels[$k].' '.money(setting("wd_{$k}_min")))->implode(', ');
    $steps = [
        ['kayit', __('Kayıt'), __('Ücretsiz üye ol, profilini tamamla'), __('E-postanla bir dakikada hesap aç. Üyelik ücretsizdir, aidat yoktur.'), [
            __('Ad, kullanıcı adı ve e-postanı gir; şehir ve cinsiyet bilgin sana uygun görevleri getirir.'),
            setting('feature_social_accounts') === '1' ? __('Görev yapacağın sosyal medya hesaplarını profiline ekle; "hesap gerekli" görevler açılır.') : null,
            __('Herkes tek hesap açabilir. Aynı cihazdan açılan çoklu hesaplar sistem tarafından yakalanır.'),
            (float) setting('onboarding_reward') > 0 ? __('Başlangıç adımlarını bitirince :a hoş geldin ödülü alırsın.', ['a' => money(setting('onboarding_reward'))]) : null,
        ]],
        ['gorev', __('Görev'), __('Görevi seç, yap, kanıtını yükle'), __('Instagram, TikTok, YouTube ve daha fazlasında takip, beğeni, yorum ve izleme görevleri.'), [
            __('Görevi aldığında :n dakika boyunca senin için ayrılır; bu sürede başkası alamaz.', ['n' => setting('claim_minutes', 60)]),
            __('Yorum görevlerinde sana özel bir yorum metni verilir, kopyalayıp yapıştırman yeterli.'),
            __('Görevi yaptıktan sonra ekran görüntüsünü yükle. Hepsi bu.'),
        ]],
        ['anket', __('Anketler'), __('Görevler bitince anketlerle devam et'), __('Bizi farklı kılan bu: manuel görevler tükense bile kazanç durmaz.'), [
            __('Anketler birkaç dakikada biter, her gün yenileri gelir.'),
            __('Uzun anketler daha çok öder; profilini doldurdukça sana uygun anket sayısı artar.'),
            __('Bu kazançlar doğrudan bakiyene işlenir, kanıt yüklemen gerekmez.'),
        ]],
        ['odul', __('Ödül'), __('Onaylansın, kazancını çek'), __('Kanıtın incelenir, onaylanınca kazancın anında bakiyene geçer.'), array_values(array_filter([
            (int) setting('auto_approve_hours') > 0 ? __('Görev veren :h saat içinde incelemezse kanıtın otomatik onaylanır.', ['h' => setting('auto_approve_hours')]) : null,
            $wdLines ? __('Çekim alt sınırları: :l.', ['l' => $wdLines]) : null,
            isset($methods['ad_balance']) ? __('İstersen kazancını reklam bakiyene aktar, %:p bonusla kendi hesabına görev ver.', ['p' => (float) setting('wd_ad_balance_bonus')]) : null,
            __('Çekim talepleri kontrol edildikten sonra en geç 48 saat içinde ödenir.'),
        ]))],
    ];
@endphp

<section class="how-hero position-relative overflow-hidden">
    <span class="blob blob-1"></span><span class="blob blob-2"></span>
    <div class="container py-5 position-relative">
        <div class="row align-items-center g-5 py-lg-4">
            <div class="col-lg-6 reveal">
                <nav class="small mb-3 opacity-75"><a href="{{ route('home') }}" class="text-white">{{ __('Ana sayfa') }}</a> › {{ __('Nasıl çalışır?') }}</nav>
                <span class="live-pill mb-3"><span class="dot"></span> {{ __('Dört adımda kazanç') }}</span>
                <h1 class="display-4 fw-bold lh-sm">{{ __('Görevi yap,') }}<br><span class="hl">{{ __('kazancını al.') }}</span></h1>
                <p class="lead opacity-75">{{ __('Kaydolduğun andan paranın hesabına geçtiği ana kadar her şeyi adım adım anlattık.') }}</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    @foreach ($steps as $n => [$id, $short])
                        <a href="#adim-{{ $id }}" class="step-pill"><b>{{ $n + 1 }}</b> {{ $short }}</a>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-6 reveal" style="--d:.15s">
                <div class="phone mx-auto">
                    <div class="phone-notch"></div>
                    <div class="phone-screen">
                        <div class="ps active">
                            <div class="text-center mb-3"><span class="ps-avatar"><i class="bi bi-person"></i></span><div class="fw-bold mt-2">{{ __('Hesap oluştur') }}</div><div class="small text-muted">{{ __('Ücretsiz · 1 dakika') }}</div></div>
                            <div class="ps-input"><i class="bi bi-person"></i> <span class="typing" data-text="{{ __('Ayşe Yılmaz') }}"></span></div>
                            <div class="ps-input"><i class="bi bi-envelope"></i> <span class="typing" data-text="ayse@ornek.com"></span></div>
                            <div class="ps-input"><i class="bi bi-lock"></i> ••••••••</div>
                            <div class="ps-btn">{{ __('Ücretsiz kayıt ol') }}</div>
                        </div>
                        <div class="ps">
                            <div class="fw-bold mb-2">{{ __('Görevler') }}</div>
                            @foreach ([['bi-instagram', '#E1306C', 'Instagram', __('Takip et'), money(0.84)], ['bi-youtube', '#FF0000', 'YouTube', __('Abone ol'), money(1.26)], ['bi-tiktok', '#000', 'TikTok', __('Video beğen'), money(0.42)]] as $i => [$ic, $c, $p, $t, $r])
                                <div class="ps-task {{ $i === 0 ? 'picked' : '' }}"><span class="platform-icon" style="background: {{ $c }}; width:34px; height:34px; font-size:1rem"><i class="bi {{ $ic }}"></i></span><div class="flex-grow-1"><div class="fw-semibold small">{{ $p }}</div><div class="small text-muted">{{ $t }}</div></div><span class="reward-badge small">+{{ $r }}</span></div>
                            @endforeach
                            <div class="ps-upload"><i class="bi bi-cloud-arrow-up"></i> {{ __('Ekran görüntüsü yüklendi') }} <i class="bi bi-check-circle-fill text-success"></i></div>
                        </div>
                        <div class="ps">
                            <div class="fw-bold mb-2">{{ __('Anketler') }}</div>
                            @foreach ([['bi-ui-checks', '#0ea5e9', __('Kısa anket'), __(':n dk', ['n' => 5]), money(4)], ['bi-ui-checks', '#7c3aed', __('Teknoloji anketi'), __(':n dk', ['n' => 12]), money(9)], ['bi-ui-checks', '#10b981', __('Otomobil sahipleri anketi'), __(':n dk', ['n' => 20]), money(18)]] as [$ic, $c, $t, $d, $r])
                                <div class="ps-task"><span class="offer-ico" style="--c: {{ $c }}; width:34px; height:34px; font-size:1rem"><i class="bi {{ $ic }}"></i></span><div class="flex-grow-1"><div class="fw-semibold small">{{ $t }}</div><div class="small text-muted">{{ $d }}</div></div><span class="reward-badge small">+{{ $r }}</span></div>
                            @endforeach
                            <div class="small text-muted text-center mt-2">{{ __('Örnek gösterim') }}</div>
                        </div>
                        <div class="ps">
                            <div class="text-center">
                                <div class="ps-check"><i class="bi bi-check-lg"></i></div>
                                <div class="fw-bold mt-2">{{ __('Kanıtın onaylandı') }}</div>
                                <div class="display-6 fw-bold text-success my-2">+{{ money(0.84) }}</div>
                                <div class="small text-muted mb-3">{{ __('bakiyene eklendi') }}</div>
                                <div class="ps-btn">{{ __('Kazancımı çek') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="phone-dots">@foreach ($steps as $n => $s)<span class="{{ $n === 0 ? 'on' : '' }}"></span>@endforeach</div>
                </div>
            </div>
        </div>
    </div>
    <svg class="hero-wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0,40 C240,80 480,0 720,30 C960,60 1200,10 1440,40 L1440,80 L0,80 Z" fill="#f5f6fa"/></svg>
</section>

<section class="container py-5">
    <div class="text-center mb-5 reveal"><span class="section-kicker">{{ __('Adım adım') }}</span><h2 class="h2 fw-bold">{{ __('Dört adımda kazancına ulaş') }}</h2><p class="text-muted">{{ __('Görevi seçmekten paranın hesabına geçmesine kadar her şey açık ve takip edilebilir.') }}</p></div>
    <div class="timeline">
        <div class="timeline-line"><div class="timeline-fill"></div></div>
        @foreach ($steps as $n => [$id, $short, $title, $lead, $bullets])
            <div class="tl-row {{ $n % 2 ? 'flip' : '' }}" id="adim-{{ $id }}">
                <div class="tl-art reveal">
                    <div class="tl-bubble">
                        @switch($id)
                            @case('kayit')
                                <div class="mini-card"><span class="ps-avatar sm"><i class="bi bi-person"></i></span><div class="flex-grow-1"><div class="bar w-75"></div><div class="bar w-50"></div></div><i class="bi bi-patch-check-fill text-success fs-4"></i></div>
                                <div class="d-flex gap-2 justify-content-center mt-2">@foreach (['bi-instagram' => '#E1306C', 'bi-tiktok' => '#000', 'bi-youtube' => '#FF0000'] as $ic => $c)<span class="platform-icon" style="background: {{ $c }}; width:32px; height:32px; font-size:.95rem"><i class="bi {{ $ic }}"></i></span>@endforeach</div>
                                @break
                            @case('gorev')
                                <div class="mini-card"><span class="platform-icon" style="background:#E1306C; width:34px; height:34px"><i class="bi bi-instagram"></i></span><div class="flex-grow-1 small"><b>Instagram</b><div class="text-muted">{{ __('Takip et') }}</div></div><span class="reward-badge small">+{{ money(0.84) }}</span></div>
                                <div class="mini-card mt-2 small"><i class="bi bi-image text-brand fs-5"></i><span class="flex-grow-1">kanit.png</span><i class="bi bi-check-circle-fill text-success"></i></div>
                                @break
                            @case('anket')
                                <div class="mini-card"><span class="offer-ico" style="--c:#0ea5e9; width:34px; height:34px"><i class="bi bi-ui-checks"></i></span><div class="flex-grow-1 small"><b>{{ __('Anket') }}</b><div class="text-muted">{{ __(':n dk', ['n' => 5]) }}</div></div><span class="reward-badge small">+{{ money(4) }}</span></div>
                                <div class="mini-card mt-2"><span class="offer-ico" style="--c:#7c3aed; width:34px; height:34px"><i class="bi bi-ui-checks"></i></span><div class="flex-grow-1 small"><b>{{ __('Uzun anket') }}</b><div class="text-muted">{{ __(':n dk', ['n' => 20]) }}</div></div><span class="reward-badge small">+{{ money(18) }}</span></div>
                                @break
                            @default
                                <div class="mini-card justify-content-center flex-column text-center"><div class="ps-check sm"><i class="bi bi-check-lg"></i></div><div class="fw-bold text-success fs-5 mt-1">+{{ money(0.84) }}</div><div class="small text-muted">{{ __('bakiyene eklendi') }}</div></div>
                                <div class="d-flex gap-2 justify-content-center mt-2">@foreach (collect($methods)->take(4) as $m)<span class="pay-chip small"><i class="bi {{ $m['icon'] }}"></i></span>@endforeach</div>
                        @endswitch
                    </div>
                </div>
                <div class="tl-dot"><span>{{ $n + 1 }}</span></div>
                <div class="tl-card reveal" style="--d:.1s">
                    <span class="tl-tag">{{ __('Adım :n', ['n' => $n + 1]) }} · {{ $short }}</span>
                    <h3 class="h4 fw-bold mt-2">{{ $title }}</h3>
                    <p class="text-muted">{{ $lead }}</p>
                    <ul class="tl-list">@foreach (array_filter($bullets) as $b)<li><i class="bi bi-check-circle-fill"></i> {{ $b }}</li>@endforeach</ul>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-6 reveal">
            <div class="card p-4 h-100">
                <span class="section-kicker"><i class="bi bi-megaphone"></i> {{ __('Görev verenler için') }}</span>
                <h2 class="h4 fw-bold">{{ __('Hesabını gerçek kullanıcılarla büyüt') }}</h2>
                <ol class="how-mini mt-2">
                    <li>{{ __('Aynı hesapla "Görev Ver" moduna geç, bakiye yükle.') }}</li>
                    <li>{{ __('Platformu, görev türünü, adedi ve hedef kitleyi seç.') }}</li>
                    <li>{{ __('Gelen kanıtları onayla; yalnız tamamlanan iş için ödersin, kalan bütçe iade edilir.') }}</li>
                </ol>
                <a href="{{ route('register') }}" class="btn btn-outline-brand mt-auto align-self-start">{{ __('Görev ver') }} <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
        <div class="col-lg-6 reveal" style="--d:.1s">
            <div class="card p-4 h-100">
                <span class="section-kicker"><i class="bi bi-shield-check"></i> {{ __('Adil ve güvenli') }}</span>
                <h2 class="h4 fw-bold">{{ __('Kurallar herkes için aynı') }}</h2>
                <ul class="tl-list mt-2">
                    <li><i class="bi bi-check-circle-fill"></i> {{ __('Her kanıt incelenir, sahte kanıt gönderen hesaplar kapatılır.') }}</li>
                    <li><i class="bi bi-check-circle-fill"></i> {{ __('Takipten çıkan veya beğeniyi geri alan kullanıcının kazancı geri alınabilir.') }}</li>
                    <li><i class="bi bi-check-circle-fill"></i> {{ __('Para çekmek için hesabının güven puanı yeterli olmalıdır.') }}</li>
                </ul>
                <a href="{{ route('page', 'terms') }}" class="btn btn-light mt-auto align-self-start">{{ __('Kullanım şartları') }}</a>
            </div>
        </div>
    </div>
</section>

<section class="container pb-5">
    <div class="cta-band p-4 p-lg-5 text-white reveal">
        <div class="row align-items-center g-3">
            <div class="col-lg-8"><h2 class="h3 fw-bold mb-1">{{ __('Hazırsan ilk görevin seni bekliyor') }}</h2><p class="mb-0 opacity-75">{{ __('Kayıt bir dakika sürer. Sorun olursa her zaman yazabilirsin.') }} <a href="{{ route('contact') }}" class="text-white text-decoration-underline">{{ __('İletişim') }}</a></p></div>
            <div class="col-lg-4 text-lg-end"><a href="{{ route('register') }}" class="btn btn-light btn-lg fw-semibold">{{ __('Ücretsiz kayıt ol') }} <i class="bi bi-arrow-right"></i></a></div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), {threshold: .15});
    document.querySelectorAll('.reveal').forEach(el => reduce ? el.classList.add('in') : io.observe(el));
    // Telefon ekranları sırayla döner
    const screens = [...document.querySelectorAll('.phone .ps')], dots = [...document.querySelectorAll('.phone-dots span')];
    const typeIn = scr => scr.querySelectorAll('.typing').forEach(el => { const t = el.dataset.text; if (reduce) { el.textContent = t; return; } let i = 0; el.textContent = ''; const s = setInterval(() => { el.textContent = t.slice(0, ++i); if (i >= t.length) clearInterval(s); }, 60); });
    let cur = 0;
    typeIn(screens[0]);
    const go = n => { screens[cur].classList.remove('active'); dots[cur]?.classList.remove('on'); cur = n; screens[cur].classList.add('active'); dots[cur]?.classList.add('on'); typeIn(screens[cur]); };
    dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
    if (!reduce) setInterval(() => { if (!document.hidden) go((cur + 1) % screens.length); }, 3800);
    // Zaman çizelgesi kaydırdıkça dolar
    const tl = document.querySelector('.timeline'), fill = document.querySelector('.timeline-fill');
    const onScroll = () => { const r = tl.getBoundingClientRect(), vh = innerHeight; const p = Math.min(1, Math.max(0, (vh * .6 - r.top) / r.height)); fill.style.height = (p * 100) + '%';
        document.querySelectorAll('.tl-row').forEach(row => { const d = row.querySelector('.tl-dot'); d.classList.toggle('on', d.getBoundingClientRect().top < vh * .6); }); };
    addEventListener('scroll', onScroll, {passive: true}); onScroll();
})();
</script>
@endpush
