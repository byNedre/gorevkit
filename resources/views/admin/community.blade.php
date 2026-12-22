@extends('layouts.app')
@section('title', __('Topluluk ve Oyunlar'))
@section('content')
@php
    $tabs = ['general' => __('Modüller'), 'chat' => __('Ekipler ve Sohbet'), 'badges' => __('Rozetler'), 'wheel' => __('Çark ve Çekiliş'), 'town' => __('Şato')];
    $features = [
        'chat' => [__('Ekipler ve sohbet'), __('Ana sohbet, platform ekipleri (karşılıklı takip) ve seviyeyle açılan ekipler.')],
        'live_feed' => [__('Canlı kazanç akışı'), __('Ana sayfada ve panelde kimin ne kazandığı (adlar kısmen gizli).')],
        'badges' => [__('Rozetler'), __('Görev, seri, seviye ve davet sayısına göre otomatik verilir.')],
        'crown' => [__('Şampiyon Tacı'), __('Haftalık liderlik birincisinin adının yanında bir hafta 👑 görünür.')],
        'social_accounts' => [__('Bağlı sosyal hesaplar'), __('Üyeler hesaplarını ekler; görev veren "hesap gerekli" görev açabilir.')],
        'town' => [__('Şato'), __('Karakter, altın, evcil hayvan marketi, şato yarışı ve boss etkinlikleri.')],
        'pwa' => [__('Mobil uygulama (PWA)'), __('Site telefona uygulama gibi yüklenebilir, ana ekranda simgesi olur.')],
        'wheel' => [__('Şans çarkı ve anahtarlar'), __('Görev yaptıkça anahtar kazanılır, çark para, anahtar, kalkan veya bilet verir.')],
        'lottery' => [__('Haftalık Altın Çekiliş'), __('Biriken biletlerle haftada bir çekiliş, tek kazanana ödül.')],
    ];
    $days = [1 => __('Pazartesi'), 2 => __('Salı'), 3 => __('Çarşamba'), 4 => __('Perşembe'), 5 => __('Cuma'), 6 => __('Cumartesi'), 0 => __('Pazar')];
    $segTypes = ['money' => __('Para'), 'key' => __('Anahtar'), 'shield' => __('Seri kalkanı'), 'ticket' => __('Altın Bilet'), 'none' => __('Boş (pas)')];
@endphp
<ul class="nav nav-pills mb-4 small">
    @foreach ($tabs as $k => $l)<li class="nav-item"><a class="nav-link {{ $tab === $k ? 'active bg-brand' : '' }}" href="{{ route('admin.community', ['tab' => $k]) }}">{{ $l }}</a></li>@endforeach
</ul>

@if ($tab === 'general')
<form method="post" action="{{ route('admin.community.settings') }}">@csrf
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4">
            <h2 class="h6 fw-bold">{{ __('Modülleri aç / kapat') }}</h2>
            @foreach ($features as $k => [$l, $d])
                <div class="form-check form-switch py-2 border-bottom">
                    <input class="form-check-input" type="checkbox" name="feature_{{ $k }}" value="1" id="f_{{ $k }}" @checked($s['feature_'.$k] === '1')>
                    <label class="form-check-label fw-semibold" for="f_{{ $k }}">{{ $l }}</label>
                    <div class="small text-muted">{{ $d }}</div>
                </div>
            @endforeach
            <div class="alert alert-warning small mt-3 mb-0"><i class="bi bi-exclamation-triangle"></i> {{ __('Şans çarkı ve çekiliş Türkiye’de şans oyunları mevzuatına (Milli Piyango İdaresi izni) takılabilir. Bu yüzden varsayılan olarak kapalı gelir. Açmadan önce bir hukukçuya danışın; sorumluluk site sahibindedir.') }}</div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Sohbet ve hesaplar') }}</h2>
            <div class="row g-2">
                <div class="col-6"><label class="form-label small">{{ __('Mesaj yazmak için en az onaylı görev') }}</label><input type="number" name="chat_min_approved" value="{{ $s['chat_min_approved'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('İki mesaj arası en az (saniye)') }}</label><input type="number" name="chat_slow_seconds" value="{{ $s['chat_slow_seconds'] }}" class="form-control"></div>
                <div class="col-12"><label class="form-label small">{{ __('Başlangıç rehberinde istenen sosyal hesap sayısı (0 = adım yok)') }}</label><input type="number" name="onboarding_social_count" value="{{ $s['onboarding_social_count'] }}" class="form-control"></div>
            </div>
            <div class="small text-muted mt-2">{{ __('Kayıtlı sosyal hesap: :n', ['n' => $socialCount]) }}</div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Referans bonusu') }}</h2>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="referral_bonus_enabled" value="1" id="rb" @checked($s['referral_bonus_enabled'] === '1')><label class="form-check-label" for="rb">{{ __('Davet edilen kişi N görevi bitirince ikisine de bonus ver') }}</label></div>
            <div class="row g-2">
                <div class="col-4"><label class="form-label small">{{ __('Görev sayısı') }}</label><input type="number" name="referral_bonus_tasks" value="{{ $s['referral_bonus_tasks'] }}" class="form-control"></div>
                <div class="col-4"><label class="form-label small">{{ __('Davet edene') }}</label><input name="referral_bonus_referrer" value="{{ $s['referral_bonus_referrer'] }}" class="form-control"></div>
                <div class="col-4"><label class="form-label small">{{ __('Davet edilene') }}</label><input name="referral_bonus_referee" value="{{ $s['referral_bonus_referee'] }}" class="form-control"></div>
            </div>
            <div class="small text-muted mt-2">{{ __('Aynı IP’den açılan davetlere ödenmez. Bonus sitenin kasasından çıkar.') }}</div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Çark ve çekiliş') }}</h2>
            <div class="row g-2">
                <div class="col-6"><label class="form-label small">{{ __('Kaç onaylı görevde 1 anahtar') }}</label><input type="number" name="wheel_tasks_per_key" value="{{ $s['wheel_tasks_per_key'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Haftalık çekiliş ödülü') }}</label><input name="lottery_prize" value="{{ $s['lottery_prize'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Çekiliş günü') }}</label><select name="lottery_day" class="form-select">@foreach ($days as $k => $l)<option value="{{ $k }}" @selected((int) $s['lottery_day'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label small">{{ __('Çekiliş saati') }}</label><input type="number" name="lottery_hour" min="0" max="23" value="{{ $s['lottery_hour'] }}" class="form-control"></div>
            </div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Şato') }}</h2>
            <div class="row g-2">
                <div class="col-6"><label class="form-label small">{{ __('Onaylı görev başı altın') }}</label><input type="number" name="town_coins_task" value="{{ $s['town_coins_task'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Anket/teklif başı altın') }}</label><input type="number" name="town_coins_offer" value="{{ $s['town_coins_offer'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Şato yarışı üye ödülü') }}</label><input name="castle_race_reward" value="{{ $s['castle_race_reward'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Şato değiştirme aralığı (gün)') }}</label><input type="number" name="castle_change_days" value="{{ $s['castle_change_days'] }}" class="form-control"></div>
            </div>
        </div>
        <button class="btn btn-brand">{{ __('Kaydet') }}</button>
    </div>
</div>
</form>
@endif

@if ($tab === 'chat')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4"><div class="card-header bg-white fw-semibold">{{ __('Ekipler') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @foreach ($rooms->push(new \App\Models\ChatRoom(['kind' => 'team', 'min_level' => 1, 'is_active' => true])) as $r)
                    <tr><form method="post" action="{{ route('admin.community.room', $r->exists ? $r : null) }}">@csrf
                        <td><input name="name_tr" value="{{ $r->name_tr }}" class="form-control form-control-sm mb-1" placeholder="{{ __('Yeni ekip') }}" required><input name="name_en" value="{{ $r->name_en }}" class="form-control form-control-sm mb-1" placeholder="EN"><input name="description" value="{{ $r->description }}" class="form-control form-control-sm" placeholder="{{ __('Açıklama') }}"></td>
                        <td><select name="kind" class="form-select form-select-sm mb-1"><option value="team">{{ __('Ekip') }}</option><option value="platform" @selected($r->kind === 'platform')>{{ __('Platform ekibi') }}</option><option value="main" @selected($r->kind === 'main')>{{ __('Ana sohbet') }}</option></select>
                            <select name="platform_id" class="form-select form-select-sm"><option value="">—</option>@foreach ($platforms as $p)<option value="{{ $p->id }}" @selected($r->platform_id === $p->id)>{{ $p->name }}</option>@endforeach</select></td>
                        <td style="width:90px"><label class="small">{{ __('En az seviye') }}</label><input type="number" name="min_level" value="{{ $r->min_level }}" class="form-control form-control-sm"><input type="hidden" name="sort" value="{{ $r->sort }}">@if($r->exists)<div class="text-muted mt-1">{{ __(':n üye', ['n' => $r->members_count]) }}</div>@endif</td>
                        <td class="text-nowrap"><label><input type="checkbox" class="form-check-input" name="allow_links" value="1" @checked($r->allow_links)> {{ __('Bağlantı serbest') }}</label><br>
                            <label><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($r->is_active)> {{ __('Aktif') }}</label>
                            @if ($r->exists && $r->kind !== 'main')<br><label class="text-danger"><input type="checkbox" class="form-check-input" name="delete" value="1"> {{ __('Sil') }}</label>@endif
                            <br><button class="btn btn-sm {{ $r->exists ? 'btn-light' : 'btn-brand' }} mt-1">{{ $r->exists ? __('Kaydet') : __('Ekle') }}</button></td>
                    </form></tr>
                @endforeach
            </table></div></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Son mesajlar') }}</div>
            <div style="max-height: 70vh; overflow-y: auto">
                @forelse ($messages as $m)
                    <div class="p-2 border-bottom small">
                        <div class="d-flex gap-2"><a href="{{ route('admin.users.show', $m->user) }}" class="fw-semibold">{{ $m->user->username }}</a><span class="text-muted">{{ $m->room?->name }} · {{ $m->created_at?->format('d.m H:i') }}</span>
                            <form method="post" action="{{ route('admin.community.message.delete', $m) }}" class="ms-auto">@csrf<button class="btn btn-sm btn-link text-danger p-0">{{ __('Sil') }}</button></form></div>
                        <div>{{ $m->body }}</div>
                        <form method="post" action="{{ route('admin.community.mute', $m->user) }}" class="d-flex gap-1 mt-1">@csrf
                            <select name="hours" class="form-select form-select-sm w-auto"><option value="1">1 {{ __('saat') }}</option><option value="24">1 {{ __('gün') }}</option><option value="168">7 {{ __('gün') }}</option><option value="8760">{{ __('Kalıcı') }}</option><option value="0">{{ __('Kaldır') }}</option></select>
                            <label class="small align-self-center"><input type="checkbox" name="purge" value="1"> {{ __('tüm mesajlarını sil') }}</label>
                            <button class="btn btn-sm btn-light">{{ __('Uzaklaştır') }}</button>
                        </form>
                    </div>
                @empty
                    <div class="p-3 text-muted small">{{ __('Henüz mesaj yok.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endif

@if ($tab === 'badges')
<div class="card"><div class="table-responsive"><table class="table mb-0 small align-middle">
    <thead><tr><th></th><th>{{ __('Ad (TR / EN)') }}</th><th>{{ __('Simge ve renk') }}</th><th>{{ __('Ölçüt') }}</th><th>{{ __('Eşik') }}</th><th></th></tr></thead>
    @foreach ($badges->push(new \App\Models\Badge(['icon' => 'bi-award', 'color' => '#f5a524', 'metric' => 'approved_tasks', 'threshold' => 10, 'is_active' => true])) as $b)
        <tr><form method="post" action="{{ route('admin.community.badge', $b->exists ? $b : null) }}">@csrf
            <td><span class="badge rounded-circle p-2" style="background: {{ $b->color }}"><i class="bi {{ $b->icon }} text-white"></i></span></td>
            <td><input name="name_tr" value="{{ $b->name_tr }}" class="form-control form-control-sm mb-1" placeholder="{{ __('Yeni rozet') }}" required><input name="name_en" value="{{ $b->name_en }}" class="form-control form-control-sm" placeholder="EN"></td>
            <td><input name="icon" value="{{ $b->icon }}" class="form-control form-control-sm mb-1" style="width:140px"><input type="color" name="color" value="{{ $b->color }}" class="form-control form-control-color form-control-sm"></td>
            <td><select name="metric" class="form-select form-select-sm">@foreach (\App\Models\Badge::metricLabels() as $k => $l)<option value="{{ $k }}" @selected($b->metric === $k)>{{ $l }}</option>@endforeach</select></td>
            <td><input type="number" name="threshold" value="{{ $b->threshold }}" class="form-control form-control-sm" style="width:90px"></td>
            <td class="text-nowrap"><label><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($b->is_active)> {{ __('Aktif') }}</label>
                @if ($b->exists)<label class="text-danger ms-2"><input type="checkbox" class="form-check-input" name="delete" value="1"> {{ __('Sil') }}</label>@endif
                <button class="btn btn-sm {{ $b->exists ? 'btn-light' : 'btn-brand' }} ms-2">{{ $b->exists ? __('Kaydet') : __('Ekle') }}</button></td>
        </form></tr>
    @endforeach
</table></div></div>
<p class="small text-muted mt-2">{{ __('Simge adları Bootstrap Icons’tan (ör. bi-trophy, bi-fire). Rozetler görev onayında ve rozet sayfası açılınca kontrol edilir.') }}</p>
@endif

@if ($tab === 'wheel')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Çark dilimleri') }}</div><div class="table-responsive"><table class="table mb-0 small align-middle">
            <thead><tr><th>{{ __('Etiket') }}</th><th>{{ __('Tür') }}</th><th>{{ __('Miktar') }}</th><th>{{ __('Ağırlık') }}</th><th>{{ __('Olasılık') }}</th><th></th></tr></thead>
            @php $totalW = max(1, $segments->where('is_active', true)->sum('weight')); @endphp
            @foreach ($segments->push(new \App\Models\WheelSegment(['type' => 'money', 'amount' => 0.1, 'weight' => 10, 'color' => '#5b3df5', 'is_active' => true])) as $sg)
                <tr><form method="post" action="{{ route('admin.community.segment', $sg->exists ? $sg : null) }}">@csrf
                    <td><input name="label" value="{{ $sg->label }}" class="form-control form-control-sm mb-1" placeholder="{{ __('Yeni dilim') }}" required><input type="color" name="color" value="{{ $sg->color }}" class="form-control form-control-color form-control-sm"></td>
                    <td><select name="type" class="form-select form-select-sm">@foreach ($segTypes as $k => $l)<option value="{{ $k }}" @selected($sg->type === $k)>{{ $l }}</option>@endforeach</select></td>
                    <td><input name="amount" value="{{ $sg->amount }}" class="form-control form-control-sm" style="width:80px"></td>
                    <td><input type="number" name="weight" value="{{ $sg->weight }}" class="form-control form-control-sm" style="width:80px"></td>
                    <td>@if($sg->exists && $sg->is_active)%{{ number_format($sg->weight / $totalW * 100, 1, ',', '.') }}@endif</td>
                    <td class="text-nowrap"><label><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($sg->is_active)> {{ __('Aktif') }}</label>
                        @if ($sg->exists)<label class="text-danger ms-2"><input type="checkbox" class="form-check-input" name="delete" value="1"> {{ __('Sil') }}</label>@endif
                        <button class="btn btn-sm {{ $sg->exists ? 'btn-light' : 'btn-brand' }} ms-2">{{ $sg->exists ? __('Kaydet') : __('Ekle') }}</button></td>
                </form></tr>
            @endforeach
        </table></div></div>
        <p class="small text-muted mt-2">{{ __('Miktar: para türünde tutar, diğerlerinde adet. Ağırlık arttıkça dilim daha sık çıkar.') }}</p>
    </div>
    <div class="col-lg-4">
        <div class="card p-4"><h2 class="h6 fw-bold">{{ __('Çekilişler') }}</h2>
            @forelse ($draws as $d)
                <div class="d-flex justify-content-between small py-1 border-bottom"><span>{{ $d->draw_at->format('d.m.Y H:i') }} · {{ $d->tickets_total }} {{ __('bilet') }}</span>
                    <span>@if($d->status === 'drawn'){{ $d->winner?->username }} · {{ money($d->prize) }}@elseif($d->status === 'open')<span class="badge text-bg-success">{{ __('Açık') }}</span>@else<span class="text-muted">{{ __('Katılım yok') }}</span>@endif</span></div>
            @empty
                <div class="small text-muted">{{ __('Henüz çekiliş yok.') }}</div>
            @endforelse
        </div>
    </div>
</div>
@endif

@if ($tab === 'town')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 mb-4"><h2 class="h6 fw-bold">{{ __('Yeni boss etkinliği') }}</h2>
            <form method="post" action="{{ route('admin.community.boss') }}" class="row g-2">@csrf
                <div class="col-8"><input name="name" class="form-control" placeholder="{{ __('Ad (ör. Kara Ejderha)') }}" required></div>
                <div class="col-4"><input name="emoji" class="form-control" value="🐉" required></div>
                <div class="col-6"><label class="form-label small">{{ __('Can (HP)') }}</label><input type="number" name="hp" value="5000" class="form-control" required></div>
                <div class="col-6"><label class="form-label small">{{ __('Ödül havuzu') }}</label><input name="prize_pool" value="100" class="form-control" required></div>
                <div class="col-6"><label class="form-label small">{{ __('Başlangıç') }}</label><input type="datetime-local" name="starts_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="form-control" required></div>
                <div class="col-6"><label class="form-label small">{{ __('Bitiş') }}</label><input type="datetime-local" name="ends_at" value="{{ now()->addDays(3)->format('Y-m-d\TH:i') }}" class="form-control" required></div>
                <div class="col-12"><button class="btn btn-brand">{{ __('Başlat') }}</button></div>
            </form>
            <p class="small text-muted mt-2 mb-0">{{ __('Her onaylı görev 10, her anket/teklif 2 hasar verir. Boss süre bitmeden yenilirse havuz, verilen hasara göre bölüştürülür; yenilmezse ödeme yapılmaz.') }}</p>
        </div>
        <div class="card p-4 mb-4"><h2 class="h6 fw-bold">{{ __('Boss etkinlikleri') }}</h2>
            @forelse ($bosses as $b)
                <div class="d-flex align-items-center gap-2 small py-1 border-bottom"><span class="fs-5">{{ $b->emoji }}</span><span class="flex-grow-1">{{ $b->name }} · {{ $b->damage }}/{{ $b->hp }} · {{ money($b->prize_pool) }} · {{ $b->ends_at->format('d.m H:i') }}</span>
                    <span class="badge {{ $b->status === 'won' ? 'text-bg-success' : ($b->status === 'active' ? 'text-bg-primary' : 'text-bg-secondary') }}">{{ ['active' => __('Sürüyor'), 'won' => __('Yenildi'), 'lost' => __('Kaçtı')][$b->status] ?? $b->status }}</span>
                    @if ($b->status === 'active')<form method="post" action="{{ route('admin.community.boss.cancel', $b) }}" data-confirm="{{ __('Etkinlik ödülsüz bitirilsin mi?') }}">@csrf<button class="btn btn-sm btn-link text-danger p-0">{{ __('Bitir') }}</button></form>@endif</div>
            @empty
                <div class="small text-muted">{{ __('Henüz etkinlik yok.') }}</div>
            @endforelse
        </div>
        <div class="card p-4"><h2 class="h6 fw-bold">{{ __('Şatolar') }}</h2>
            @foreach ($castles as $c)
                <form method="post" action="{{ route('admin.community.castle', $c) }}" class="d-flex gap-2 mb-2">@csrf
                    <input name="emoji" value="{{ $c->emoji }}" class="form-control form-control-sm" style="width:60px">
                    <input name="name_tr" value="{{ $c->name_tr }}" class="form-control form-control-sm"><input name="name_en" value="{{ $c->name_en }}" class="form-control form-control-sm" placeholder="EN">
                    <input type="color" name="color" value="{{ $c->color }}" class="form-control form-control-color form-control-sm">
                    <span class="small text-muted align-self-center text-nowrap">{{ __(':n üye', ['n' => $c->members_count]) }}</span>
                    <button class="btn btn-sm btn-light">{{ __('Kaydet') }}</button>
                </form>
            @endforeach
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Market: evcil hayvanlar') }}</div><div class="table-responsive"><table class="table mb-0 small align-middle">
            @foreach ($items->push(new \App\Models\TownItem(['emoji' => '🐰', 'price' => 300, 'min_level' => 1, 'is_active' => true])) as $it)
                <tr><form method="post" action="{{ route('admin.community.item', $it->exists ? $it : null) }}">@csrf
                    <td><input name="emoji" value="{{ $it->emoji }}" class="form-control form-control-sm" style="width:60px"></td>
                    <td><input name="name_tr" value="{{ $it->name_tr }}" class="form-control form-control-sm mb-1" placeholder="{{ __('Yeni hayvan') }}" required><input name="name_en" value="{{ $it->name_en }}" class="form-control form-control-sm" placeholder="EN"></td>
                    <td><label class="small">🪙</label><input type="number" name="price" value="{{ $it->price }}" class="form-control form-control-sm" style="width:80px"></td>
                    <td><label class="small">{{ __('Sv.') }}</label><input type="number" name="min_level" value="{{ $it->min_level }}" class="form-control form-control-sm" style="width:60px"></td>
                    <td class="text-nowrap"><label><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($it->is_active)> {{ __('Aktif') }}</label>
                        @if ($it->exists)<br><label class="text-danger"><input type="checkbox" class="form-check-input" name="delete" value="1"> {{ __('Sil') }}</label>@endif
                        <br><button class="btn btn-sm {{ $it->exists ? 'btn-light' : 'btn-brand' }} mt-1">{{ $it->exists ? __('Kaydet') : __('Ekle') }}</button></td>
                </form></tr>
            @endforeach
        </table></div></div>
    </div>
</div>
@endif
@endsection
