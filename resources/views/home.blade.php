@extends('layouts.guest')
@section('content')
<script>document.documentElement.classList.add('anim')</script>
@php
    $tickerLoop = $ticker;
    while ($tickerLoop && count($tickerLoop) < 8) { $tickerLoop = array_merge($tickerLoop, $ticker); }
    $toasts = collect($feed)->map(fn ($f) => ['icon' => 'bi-lightning-charge-fill', 'title' => $f['user'], 'text' => $f['text'], 'amount' => '+'.money($f['amount']), 'ago' => $f['ago']])
        ->concat($openTasks->map(fn ($c) => ['icon' => $c->taskType->platform->icon ?: 'bi-globe', 'color' => $c->taskType->platform->color, 'title' => __('Yeni görev'), 'text' => $c->taskType->platform->name.' · '.$c->taskType->name, 'amount' => '+'.money($c->worker_reward), 'ago' => __(':n kişilik yer kaldı', ['n' => $c->remaining()])]))
        ->take(10)->values();
@endphp

@if ($tickerLoop)
<div class="ticker" aria-label="{{ __('Canlı hareketler') }}">
    <div class="ticker-track">
        @foreach ([1, 2] as $copy)
            <div class="ticker-group" @if($copy === 2) aria-hidden="true" @endif>
                @foreach ($tickerLoop as $t)
                    <span class="ticker-item"><i class="bi {{ $t['icon'] }}"></i> {{ $t['text'] }} @if($t['amount'])<b>{{ $t['amount'] }}</b>@endif</span>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
@endif

<section class="hero hero-live position-relative overflow-hidden">
    <span class="blob blob-1"></span><span class="blob blob-2"></span><span class="blob blob-3"></span>
    <div class="container py-5 position-relative">
        <div class="row align-items-center g-5 py-lg-4">
            <div class="col-lg-7 reveal">
                @if ($openSlots > 0)
                    <span class="live-pill mb-3"><span class="dot"></span> {{ __('Şu an :n görev yeri açık', ['n' => number_format($openSlots, 0, ',', '.')]) }}</span>
                @else
                    <span class="live-pill mb-3"><span class="dot"></span> {{ __('Anketler 7/24 açık') }}</span>
                @endif
                <h1 class="display-4 fw-bold lh-sm mb-3">{{ setting('site_tagline') ?: __('Görev yap, kazan') }}</h1>
                <p class="fs-4 mb-2 opacity-90">{{ __('Bugün kazandıran:') }} <span class="rotator" data-words="{{ json_encode($words) }}">{{ $words[0] ?? '' }}</span><span class="caret">|</span></p>
                <p class="lead opacity-75 mb-4">{{ __('Sosyal medya görevleri ve anketlerle her gün kazan. Görev bitmez: manuel görevler tükenince anketler seni bekler.') }}</p>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('register') }}" class="btn btn-light btn-lg fw-semibold btn-shine"><i class="bi bi-rocket-takeoff"></i> {{ __('Hemen kazanmaya başla') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-outline-light btn-lg">{{ __('Görev ver, tanıtım yap') }}</a>
                </div>
                @if ($samples || $networks)
                    <a href="#anketler" class="hero-offer-link mt-3"><i class="bi bi-ui-checks"></i> {{ __('Görevler bitince de kazanç sürer: anketler en çok kazandıran işler') }} <i class="bi bi-arrow-down-short"></i></a>
                @endif
                <div class="d-flex flex-wrap gap-3 mt-4 small opacity-90">
                    <span><i class="bi bi-check-circle-fill"></i> {{ __('Ücretsiz üyelik') }}</span>
                    @if ($minWithdraw !== null)<span><i class="bi bi-check-circle-fill"></i> {{ __('En az :a ile çekim', ['a' => money($minWithdraw)]) }}</span>@endif
                    <span><i class="bi bi-check-circle-fill"></i> {{ __(':n farklı ödeme yöntemi', ['n' => count($methods)]) }}</span>
                </div>
            </div>
            <div class="col-lg-5 reveal" style="--d:.15s">
                @if ($toasts->isNotEmpty())
                    <div class="toast-stage" data-toasts="{{ json_encode($toasts) }}">
                        <div class="toast-card"><span class="ti"><i class="bi bi-lightning-charge-fill"></i></span><div class="flex-grow-1 min-w-0"><div class="fw-semibold"></div><div class="small text-muted text-truncate"></div></div><b class="text-success"></b></div>
                    </div>
                @endif
                @if ($statCards->isNotEmpty())
                    <div class="row g-3 mt-1">
                        @foreach ($statCards as [$k, $label, $icon, $value, $isMoney])
                            <div class="col-6"><div class="glass p-3 h-100"><i class="bi {{ $icon }} fs-4"></i>
                                <div class="fs-3 fw-bold" data-count="{{ $value }}" data-money="{{ $isMoney ? 1 : 0 }}" data-cur="{{ $isMoney ? setting('currency', 'TL') : '' }}" data-pos="{{ setting('currency_position', 'after') }}">{{ $isMoney ? money($value) : number_format($value, 0, ',', '.') }}</div>
                                <div class="small opacity-75">{{ $label }}</div></div></div>
                        @endforeach
                    </div>
                @else
                    <div class="row g-3 mt-1">
                        @foreach ([['bi-lightning-charge', __('Anında başla'), __('Kayıttan bir dakika sonra ilk görevin hazır.')], ['bi-shield-check', __('Güvenli ödeme'), __('Her çekim elle kontrol edilip ödenir.')], ['bi-controller', __('Hiç bitmeyen kazanç'), __('Görev bitince anketler seni bekler.')], ['bi-gift', __('Her gün ödül'), __('Giriş serisi, günlük hedefler, haftalık yarış.')]] as [$i, $t, $d])
                            <div class="col-6"><div class="glass p-3 h-100"><i class="bi {{ $i }} fs-4"></i><div class="fw-bold mt-1">{{ $t }}</div><div class="small opacity-75">{{ $d }}</div></div></div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
    <svg class="hero-wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0,40 C240,80 480,0 720,30 C960,60 1200,10 1440,40 L1440,80 L0,80 Z" fill="#f5f6fa"/></svg>
</section>

@if ($platforms->isNotEmpty())
<section class="py-4">
    <div class="container"><div class="text-center small text-muted text-uppercase fw-semibold mb-3 ls-1">{{ __('Görev yapabileceğin platformlar') }}</div></div>
    <div class="logo-marquee">
        <div class="logo-track">
            @foreach ([1, 2] as $copy)
                @foreach ($platforms->count() < 6 ? $platforms->concat($platforms) : $platforms as $p)
                    <span class="logo-chip" @if($copy === 2) aria-hidden="true" @endif><span class="platform-icon" style="background: {{ $p->color ?? '#6c757d' }}"><i class="bi {{ $p->icon ?? 'bi-globe' }}"></i></span> {{ $p->name }}</span>
                @endforeach
            @endforeach
        </div>
    </div>
</section>
@endif

@if ($openTasks->isNotEmpty())
<section class="container py-5">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4 reveal">
        <div><span class="section-kicker"><span class="dot"></span> {{ __('Şu an açık') }}</span><h2 class="h3 fw-bold mb-0">{{ __('Seni bekleyen görevler') }}</h2></div>
        <a href="{{ route('register') }}" class="btn btn-brand">{{ __('Tümünü gör') }} <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        @foreach ($openTasks as $i => $c)
            <div class="col-sm-6 col-lg-3 reveal" style="--d:{{ $i * 0.06 }}s">
                <a href="{{ route('register') }}" class="card task-teaser p-3 h-100 text-reset text-decoration-none">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        @include('partials.platform-icon', ['p' => $c->taskType->platform])
                        <div class="min-w-0"><div class="fw-semibold text-truncate">{{ $c->taskType->platform->name }}</div><div class="small text-muted text-truncate">{{ $c->taskType->name }}</div></div>
                        <span class="reward-badge ms-auto">+{{ money($c->worker_reward) }}</span>
                    </div>
                    <div class="progress" style="height:6px"><div class="progress-bar bg-brand" style="width: {{ $c->progressPercent() }}%"></div></div>
                    <div class="small text-muted mt-2"><i class="bi bi-people"></i> {{ __(':n kişilik yer kaldı', ['n' => $c->remaining()]) }}</div>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endif


@if ($samples || $networks)
<section class="offer-zone py-5" id="anketler">
    <div class="container py-lg-4">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5 reveal">
                <span class="section-kicker text-warning"><i class="bi bi-stars"></i> {{ __('Bizi farklı kılan') }}</span>
                <h2 class="display-6 fw-bold text-white">{{ __('Görevler bitti mi? Kazanç bitmez.') }}</h2>
                <p class="lead text-white-50">{{ __('Çoğu görev sitesinde iş bitince beklersin. Burada anket doldurur, kazanmaya devam edersin. Üstelik anketler en yüksek ödeyen işlerdir.') }}</p>
                <div class="row g-3 my-3">
                    @foreach ([['bi-ui-checks', __('Kısa anketler'), __('Çoğu birkaç dakikada biter')], ['bi-calendar-check', __('Her gün yeni'), __('Görev beklemene gerek yok')], ['bi-lightning-charge', __('Anında ödeme'), __('Bitirdiğin an bakiyende')]] as [$i, $t, $d])
                        <div class="col-4"><div class="offer-mini"><i class="bi {{ $i }}"></i><div class="fw-semibold">{{ $t }}</div><div class="small text-white-50">{{ $d }}</div></div></div>
                    @endforeach
                </div>
                @if ($networks)
                    <div class="small text-white-50 mb-2">{{ __('Bağlı ağlar') }}</div>
                    <div class="d-flex flex-wrap gap-2 mb-4">@foreach ($networks as $n)<span class="net-chip">{{ $n }}</span>@endforeach</div>
                @endif
                <a href="{{ route('register') }}" class="btn btn-warning btn-lg fw-semibold"><i class="bi bi-ui-checks"></i> {{ __('Anketlere başla') }}</a>
            </div>
            @if ($samples)
            <div class="col-lg-7 reveal" style="--d:.15s">
                <div class="offer-preview">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="fw-semibold"><i class="bi bi-ui-checks text-brand"></i> {{ __('Anketler') }}</div>
                        <span class="badge rounded-pill text-bg-light border">{{ __('Örnek ön izleme') }}</span>
                    </div>
                    <div class="offer-list">
                        @foreach ($samples as $o)
                            @php [$oi, $oc, $ol] = ['bi-ui-checks', '#0ea5e9', __('Anket')]; @endphp
                            <div class="offer-row" data-type="{{ $o['type'] }}">
                                <span class="offer-ico" style="--c: {{ $oc }}"><i class="bi {{ $oi }}"></i></span>
                                <div class="flex-grow-1 min-w-0"><div class="fw-semibold text-truncate">{{ $o['title'] }}</div><div class="small text-muted">{{ $ol }} · <i class="bi bi-clock"></i> {{ $o['time'] }}</div></div>
                                <span class="reward-badge">{{ $o['reward'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="small text-muted mt-3"><i class="bi bi-info-circle"></i> {{ __('Örnek gösterimdir. Gerçek teklifler ve tutarlar ağa, ülkeye ve profiline göre değişir; üye olunca kendi tekliflerini görürsün.') }}</div>
                </div>
            </div>
            @endif
        </div>
    </div>
</section>
@endif

<section class="container py-5">
    <div class="text-center mb-4 reveal"><span class="section-kicker">{{ __('Kazanç yolları') }}</span><h2 class="h3 fw-bold">{{ __('Kazanmanın birçok yolu var') }}</h2></div>
    <div class="row g-3">
        @php
            $ways = [['bi-hand-thumbs-up', '#e1306c', __('Sosyal medya görevleri'), __('Takip, beğeni, yorum, izleme ve uygulama görevleri.')],
                ['bi-ui-checks', '#7c3aed', __('Anketler'), __('Görev bitince anket doldur, kazanmaya devam et.')],
                ['bi-calendar-check', '#f59e0b', __('Günlük seri'), __('Her gün gir, serini büyüt, 7. ve 30. günde büyük ödül al.')],
                ['bi-trophy', '#10b981', __('Haftalık yarış'), __('En çok görev yapanlar her hafta ödül kazanır.')]];
            if (\App\Services\CommunityService::on('town')) $ways[] = ['bi-bricks', '#8b5cf6', __('Şato'), __('Şatonu seç, altın topla, kuşatmaları püskürt, haftalık yarışı kazan.')];
            if (\App\Services\CommunityService::on('chat')) $ways[] = ['bi-chat-dots', '#06b6d4', __('Ekipler ve sohbet'), __('Platform ekiplerine katıl, birlikte daha hızlı büyü.')];
            if (\App\Services\CommunityService::on('wheel')) $ways[] = ['bi-bullseye', '#ef4444', __('Şans çarkı'), __('Görev yaptıkça anahtar kazan, çarkı çevir.')];
            $ways[] = ['bi-people', '#64748b', __('Arkadaşını davet et'), __('Davet ettiklerinin kazancından pay al.')];
        @endphp
        @foreach ($ways as $i => [$icon, $color, $t, $d])
            <div class="col-sm-6 col-lg-3 reveal" style="--d:{{ ($i % 4) * 0.06 }}s">
                <div class="card way-card p-4 h-100"><span class="way-icon" style="--c: {{ $color }}"><i class="bi {{ $icon }}"></i></span><h3 class="h6 fw-bold mt-3">{{ $t }}</h3><p class="small text-muted mb-0">{{ $d }}</p></div>
            </div>
        @endforeach
    </div>
</section>

<section class="steps-band py-5" id="nasil">
    <div class="container">
        <h2 class="h3 fw-bold mb-1 text-center reveal">{{ __('Nasıl çalışır?') }}</h2>
        <p class="text-center mb-4 reveal"><a href="{{ route('how') }}" class="fw-semibold">{{ __('Adım adım anlatımı gör') }} <i class="bi bi-arrow-right"></i></a></p>
        <div class="row g-4 text-center steps">
            @foreach ([['bi-person-plus', __('Ücretsiz üye ol'), __('Bir dakikada hesabını aç.')], ['bi-list-check', __('Görev seç ve yap'), __('Takip, beğeni, yorum veya anket görevlerinden birini seç.')], ['bi-camera', __('Kanıtını gönder'), __('Ekran görüntüsünü yükle, onaylanınca kazancın bakiyene geçsin.')], ['bi-bank', __('Parayı çek'), __('Havale, Papara veya oyun kodu olarak çek, ya da kendi reklamını ver.')]] as $n => [$i, $t, $d])
                <div class="col-md-3 reveal" style="--d:{{ $n * 0.1 }}s"><div class="step"><span class="step-no">{{ $n + 1 }}</span><i class="bi {{ $i }} fs-1 text-brand"></i><h3 class="h6 fw-bold mt-2">{{ $t }}</h3><p class="small text-muted mb-0">{{ $d }}</p></div></div>
            @endforeach
        </div>
    </div>
</section>


<section class="container py-5" id="hesapla">
    <div class="calc-card p-4 p-lg-5 reveal">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <span class="section-kicker"><i class="bi bi-calculator"></i> {{ __('Kazanç hesapla') }}</span>
                <h2 class="h3 fw-bold">{{ __('Ayda ne kadar kazanabilirsin?') }}</h2>
                <p class="text-muted small">{{ __('Kaydırıcıları kendine göre ayarla.') }}</p>
                @foreach ([['tasks', __('Günde yaptığın sosyal medya görevi'), 0, 60, 15, $calc['task'], __('görev')], ['surveys', __('Günde doldurduğun anket'), 0, 10, 2, $calc['survey'], __('anket')]] as [$k, $l, $min, $max, $val, $unit, $u])
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-semibold"><label for="c-{{ $k }}">{{ $l }}</label><span><output data-out="{{ $k }}">{{ $val }}</output> {{ $u }}</span></div>
                        <input type="range" class="form-range calc-range" id="c-{{ $k }}" data-k="{{ $k }}" data-unit="{{ $unit }}" min="{{ $min }}" max="{{ $max }}" value="{{ $val }}">
                        <div class="small text-muted">{{ __('Ortalama :a', ['a' => money($unit)]) }}</div>
                    </div>
                @endforeach
            </div>
            <div class="col-lg-6">
                <div class="calc-result text-center p-4">
                    <div class="small text-uppercase ls-1 opacity-75">{{ __('Tahmini aylık kazanç') }}</div>
                    <div class="display-4 fw-bold my-2" data-calc="month">0</div>
                    <div class="row g-2 mt-2 small">
                        <div class="col-6"><div class="calc-split"><div class="opacity-75">{{ __('Görevler') }}</div><b data-calc="tasks">0</b></div></div>
                        <div class="col-6"><div class="calc-split"><div class="opacity-75">{{ __('Anketler') }}</div><b data-calc="surveys">0</b></div></div>
                    </div>
                    <a href="{{ route('register') }}" class="btn btn-light btn-lg fw-semibold mt-4 w-100">{{ __('Hemen kazanmaya başla') }}</a>
                    <div class="small opacity-75 mt-3">{{ __('Tahmindir, kazanç garantisi değildir. Görev ve teklif sayısı güne göre değişir.') }}</div>
                </div>
            </div>
        </div>
    </div>
</section>

@if ($feed || $top)
<section class="container py-5">
    <div class="row g-4 justify-content-center">
        @if ($feed)<div class="col-lg-6 reveal">@include('partials.live-feed', ['class' => 'h-100'])</div>@endif
        @if ($top)
            <div class="col-lg-5 reveal" style="--d:.1s"><div class="card p-3 h-100">
                <div class="fw-semibold mb-2"><i class="bi bi-trophy-fill text-warning"></i> {{ __('Bu haftanın liderleri') }}</div>
                @foreach ($top as $n => $r)
                    <div class="d-flex align-items-center gap-2 py-2 border-bottom"><span class="lb-rank r{{ $n + 1 }}">{{ $n + 1 }}</span><span class="fw-semibold">@if($r['crown'])👑 @endif{{ $r['name'] }}</span><span class="ms-auto text-muted small">{{ number_format($r['score'], 0, ',', '.') }} {{ __('puan') }}</span></div>
                @endforeach
            </div></div>
        @endif
    </div>
</section>
@endif

@if ($methods)
<section class="container pb-5">
    <div class="card p-4 reveal">
        <div class="row align-items-center g-3">
            <div class="col-lg-4"><h2 class="h5 fw-bold mb-1">{{ __('Kazancını istediğin gibi çek') }}</h2><p class="small text-muted mb-0">{{ __('Talepler kontrol edilip en geç 48 saat içinde ödenir.') }}</p></div>
            <div class="col-lg-8"><div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                @foreach ($methods as $k => $m)
                    <span class="pay-chip"><i class="bi {{ $m['icon'] }}"></i> {{ \App\Http\Controllers\HomeController::methodLabels()[$k] }}@if($k !== 'ad_balance') <small class="text-muted">· {{ money(setting("wd_{$k}_min")) }}+</small>@endif</span>
                @endforeach
            </div></div>
        </div>
    </div>
</section>
@endif

@if (setting('home_faq', '1') === '1')
<section class="container pb-5" id="sss">
    <h2 class="h4 fw-bold text-center mb-4 reveal">{{ __('Sık sorulan sorular') }}</h2>
    <div class="accordion col-lg-8 mx-auto reveal" id="faq">
        @foreach ([[__('Üyelik ücretli mi?'), __('Hayır. Üyelik ve görevler tamamen ücretsizdir.')],
            [__('Ne kadar kazanabilirim?'), __('Görev başına ödül görev verenin belirlediği tutardır. Görevler bitince anketlerle kazanmaya devam edersin.')],
            [__('Kazancımı nasıl çekerim?'), $minWithdraw !== null ? __('Cüzdan sayfasından talep oluşturursun. En düşük çekim tutarı :a.', ['a' => money($minWithdraw)]) : __('Cüzdan sayfasından talep oluşturursun.')],
            [__('Kendi hesabım için görev verebilir miyim?'), __('Evet. Aynı hesapla "Görev Ver" moduna geçip kampanya oluşturabilir, kazancını reklam bakiyesine aktarabilirsin.')]] as $n => [$q, $a])
            <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button @if($n) collapsed @endif" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $n }}">{{ $q }}</button></h3>
                <div id="faq{{ $n }}" class="accordion-collapse collapse @if(!$n) show @endif" data-bs-parent="#faq"><div class="accordion-body small text-muted">{{ $a }}</div></div></div>
        @endforeach
    </div>
</section>
@endif

<section class="container pb-5" id="gorev-ver">
    <div class="cta-band p-4 p-lg-5 text-white reveal">
        <div class="row align-items-center g-3">
            <div class="col-lg-8"><h2 class="h3 fw-bold mb-1">{{ __('Hesabını büyütmek mi istiyorsun?') }}</h2><p class="mb-0 opacity-75">{{ __('Gerçek kullanıcılardan takip, beğeni, yorum ve uygulama indirme al. Yalnız tamamlanan iş için ödersin.') }}</p></div>
            <div class="col-lg-4 text-lg-end"><a href="{{ route('register') }}" class="btn btn-light btn-lg fw-semibold">{{ __('Görev ver') }} <i class="bi bi-arrow-right"></i></a></div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Değişen başlık (yazılıp silinen kelimeler)
    const r = document.querySelector('.rotator');
    if (r && !reduce) {
        const words = JSON.parse(r.dataset.words || '[]');
        let wi = 0, ci = words[0] ? words[0].length : 0, del = true;
        const tick = () => {
            const w = words[wi] || '';
            if (del) { ci--; if (ci <= 0) { del = false; wi = (wi + 1) % words.length; } }
            else { ci++; if (ci >= (words[wi] || '').length) { del = true; r.textContent = words[wi]; return setTimeout(tick, 1800); } }
            r.textContent = (words[wi] || '').slice(0, Math.max(0, ci));
            setTimeout(tick, del ? 35 : 70);
        };
        if (words.length > 1) setTimeout(tick, 2200);
    }
    // Sayaçlar
    const fmt = (n, money) => money ? n.toLocaleString('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : Math.round(n).toLocaleString('tr-TR');
    const io = new IntersectionObserver(es => es.forEach(e => {
        if (!e.isIntersecting) return;
        const el = e.target; io.unobserve(el);
        if (el.classList.contains('reveal')) { el.classList.add('in'); return; }
        const target = parseFloat(el.dataset.count), money = el.dataset.money === '1', cur = el.dataset.cur || '', before = el.dataset.pos === 'before';
        if (reduce || !target) return;
        const t0 = performance.now(), dur = 1400;
        const step = t => { const p = Math.min(1, (t - t0) / dur), v = target * (1 - Math.pow(1 - p, 3));
            el.textContent = !cur ? fmt(v, money) : (before ? cur + fmt(v, money) : fmt(v, money) + ' ' + cur); if (p < 1) requestAnimationFrame(step); };
        requestAnimationFrame(step);
    }), {threshold: .2});
    document.querySelectorAll('[data-count], .reveal').forEach(el => reduce ? el.classList.add('in') : io.observe(el));
    // Bildirim kartları
    const st = document.querySelector('.toast-stage');
    if (st) {
        const items = JSON.parse(st.dataset.toasts), card = st.querySelector('.toast-card');
        let i = 0;
        const show = () => {
            const it = items[i % items.length]; i++;
            card.classList.remove('show');
            setTimeout(() => {
                card.querySelector('.ti').style.background = it.color || '';
                card.querySelector('.ti i').className = 'bi ' + it.icon;
                card.querySelector('.fw-semibold').textContent = it.title;
                card.querySelector('.text-muted').textContent = it.text + (it.ago ? ' · ' + it.ago : '');
                card.querySelector('b').textContent = it.amount;
                card.classList.add('show');
            }, 350);
        };
        show();
        if (!reduce && items.length > 1) setInterval(() => { if (!document.hidden) show(); }, 3200);
    }
    // Kazanç hesaplama
    const ranges = document.querySelectorAll('.calc-range');
    if (ranges.length) {
        const cur = @json(setting('currency', 'TL')), before = @json(setting('currency_position') === 'before');
        const m = n => { const s = n.toLocaleString('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2}); return before ? cur + s : s + ' ' + cur; };
        const calc = () => {
            const v = {}; ranges.forEach(r => { v[r.dataset.k] = r.value * r.dataset.unit; document.querySelector('[data-out="' + r.dataset.k + '"]').textContent = r.value; });
            const parts = {tasks: v.tasks * 30, surveys: v.surveys * 30};
            Object.entries(parts).forEach(([k, n]) => document.querySelector('[data-calc="' + k + '"]').textContent = m(n));
            document.querySelector('[data-calc="month"]').textContent = m(parts.tasks + parts.surveys);
        };
        ranges.forEach(r => r.addEventListener('input', calc));
        calc();
    }
})();
</script>
@endpush
