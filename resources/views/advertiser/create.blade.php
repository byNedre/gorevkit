@extends('layouts.app')
@section('title', __('Yeni Kampanya'))
@section('content')
<form method="post" action="{{ route('advertiser.campaigns.store') }}" id="cform">
@csrf
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">1. {{ __('Platform ve görev türü') }}</h2>
            <div class="d-flex flex-wrap gap-2 mb-3" id="platforms">
                @foreach ($platforms as $i => $p)
                    @continue($p->taskTypes->isEmpty())
                    <button type="button" class="btn btn-light" data-platform="{{ $p->id }}"><i class="bi {{ $p->icon }}" style="color: {{ $p->color }}"></i> {{ $p->name }}</button>
                @endforeach
            </div>
            <div class="row g-2" id="types">
                @foreach ($platforms as $p)
                    @foreach ($p->taskTypes as $t)
                        <div class="col-md-6 d-none" data-type-of="{{ $p->id }}">
                            <input type="radio" class="btn-check" name="task_type_id" id="t{{ $t->id }}" value="{{ $t->id }}" data-min="{{ $t->min_price }}" data-platform="{{ $p->id }}" @checked(old('task_type_id') == $t->id) required>
                            <label class="btn btn-outline-secondary w-100 text-start" for="t{{ $t->id }}">{{ $t->name }}<br><span class="small text-muted">{{ __('En az :p / işlem', ['p' => money($t->min_price)]) }}</span></label>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">2. {{ __('Görev bilgileri') }}</h2>
            <div class="mb-3"><label class="form-label">{{ __('Başlık') }}</label><input name="title" class="form-control" value="{{ old('title') }}" maxlength="150" required placeholder="{{ __('Örn. Kafe sayfamızı takip et') }}"></div>
            <div class="mb-3"><label class="form-label">{{ __('Hedef bağlantı') }}</label><input type="url" name="target_url" class="form-control" value="{{ old('target_url') }}" required placeholder="https://"></div>
            @php $avs = app(\App\Services\AutoVerifyService::class); @endphp
            @if ($avs->googleEnabled() || $avs->telegramEnabled())
                <div class="alert alert-success small py-2"><i class="bi bi-lightning-charge-fill"></i>
                    {{ __('Anında onay:') }}
                    @if ($avs->googleEnabled()){{ __('YouTube abone ve beğeni görevleri otomatik kontrol edilir, kanıt incelemen gerekmez.') }}@endif
                    @if ($avs->telegramEnabled()){{ __('Telegram kanal görevlerinde :bot botunu kanalına yönetici olarak eklersen katılımlar otomatik kontrol edilir (kanal herkese açık olmalı).', ['bot' => '@'.ltrim(setting('telegram_bot_username'), '@')]) }}@endif
                </div>
            @endif
            <div class="mb-3"><label class="form-label">{{ __('Görev yapana açıklama') }}</label><textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea></div>
            <div class="mb-0"><label class="form-label">{{ __('Yorum havuzu (isteğe bağlı)') }}</label><textarea name="comment_pool" rows="3" class="form-control" placeholder="{{ __('Her satıra bir yorum. Her kullanıcıya farklı bir yorum atanır.') }}">{{ old('comment_pool') }}</textarea></div>
        </div>
        <div class="card p-4">
            <h2 class="h6 fw-bold">3. {{ __('Hedefleme (isteğe bağlı)') }}</h2>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">{{ __('Cinsiyet') }}</label><select name="gender" class="form-select"><option value="any">{{ __('Herkes') }}</option><option value="male">{{ __('Erkek') }}</option><option value="female">{{ __('Kadın') }}</option></select></div>
                <div class="col-md-3"><label class="form-label">{{ __('Şehir') }}</label><input name="city" class="form-control" value="{{ old('city') }}"></div>
                <div class="col-md-3"><label class="form-label">{{ __('Günlük limit') }}</label><input type="number" name="daily_limit" min="1" class="form-control" value="{{ old('daily_limit') }}"></div>
                <div class="col-md-3"><label class="form-label">{{ __('En az onaylı görev') }}</label><input type="number" name="min_approved_tasks" min="0" class="form-control" value="{{ old('min_approved_tasks', 0) }}"></div>
            </div>
            @if (setting('feature_social_accounts') === '1')
                <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="requires_account" value="1" id="reqacc" @checked(old('requires_account'))>
                    <label class="form-check-label" for="reqacc">{{ __('Hesap gerekli: görevi yalnızca bu platformda hesabını profiline eklemiş üyeler alabilsin (hesap adı kanıtta sana gösterilir)') }}</label></div>
            @endif
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-4 position-sticky" style="top: 80px">
            <h2 class="h6 fw-bold">4. {{ __('Bütçe') }}</h2>
            <div class="mb-3"><label class="form-label">{{ __('Adet') }}</label><input type="number" name="quantity" min="{{ $minQty }}" class="form-control" value="{{ old('quantity', 100) }}" required></div>
            <div class="mb-3"><label class="form-label">{{ __('İşlem başı fiyat') }}</label><input type="number" step="0.01" name="unit_price" class="form-control" value="{{ old('unit_price') }}" required></div>
            <ul class="list-unstyled small mb-3">
                <li class="d-flex justify-content-between"><span>{{ __('Toplam') }}</span><strong id="total">-</strong></li>
                <li class="d-flex justify-content-between text-muted"><span>{{ __('Görev yapana giden') }}</span><span id="worker">-</span></li>
                <li class="d-flex justify-content-between text-muted"><span>{{ __('Bakiyen') }}</span><span>{{ money(auth()->user()->ad_balance) }}</span></li>
            </ul>
            <button class="btn btn-brand w-100">{{ __('Kampanyayı oluştur') }}</button>
            <div class="form-text">{{ __('Tutar bakiyenden düşülür. Kullanılmayan kısmı kampanyayı kapattığında iade edilir.') }}</div>
            <a href="{{ route('advertiser.balance') }}" class="small mt-2">{{ __('Bakiye yükle') }}</a>
        </div>
    </div>
</div>
</form>
@push('scripts')
<script>
const commission = {{ $commission }};
const fmt = n => n.toLocaleString('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' {{ setting('currency') }}';
function pickPlatform(id) {
    document.querySelectorAll('[data-platform]').forEach(b => { if (b.tagName === 'BUTTON') b.classList.toggle('btn-brand', b.dataset.platform == id); });
    document.querySelectorAll('[data-type-of]').forEach(d => d.classList.toggle('d-none', d.dataset.typeOf != id));
}
document.querySelectorAll('#platforms button').forEach(b => b.addEventListener('click', () => pickPlatform(b.dataset.platform)));
const checked = document.querySelector('input[name=task_type_id]:checked');
pickPlatform(checked ? checked.dataset.platform : document.querySelector('#platforms button')?.dataset.platform);
function calc() {
    const q = parseFloat(document.querySelector('[name=quantity]').value) || 0;
    const p = parseFloat(document.querySelector('[name=unit_price]').value) || 0;
    document.getElementById('total').textContent = fmt(q * p);
    document.getElementById('worker').textContent = fmt(p * (100 - commission) / 100) + ' / {{ __('işlem') }}';
}
document.querySelectorAll('input[name=task_type_id]').forEach(r => r.addEventListener('change', () => {
    const price = document.querySelector('[name=unit_price]');
    price.min = r.dataset.min; if (!price.value || parseFloat(price.value) < parseFloat(r.dataset.min)) price.value = r.dataset.min; calc();
}));
document.querySelectorAll('[name=quantity],[name=unit_price]').forEach(i => i.addEventListener('input', calc));
calc();
</script>
@endpush
@endsection
