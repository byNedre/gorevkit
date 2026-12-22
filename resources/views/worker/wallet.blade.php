@extends('layouts.app')
@section('title', __('Cüzdan ve Çekim'))
@section('content')
@php $labels = ['bank' => __('Banka havalesi'), 'papara' => 'Papara', 'google_play' => __('Google Play kodu'), 'app_store' => __('App Store kodu'), 'steam' => __('Steam kodu'), 'playstation' => __('PlayStation kodu'), 'ad_balance' => __('Reklam bakiyesine aktar')]; @endphp
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4 mb-4 bg-brand text-white">
            <div class="small opacity-75">{{ __('Çekilebilir bakiye') }}</div>
            <div class="display-6 fw-bold">{{ money($user->earn_balance) }}</div>
            <div class="small opacity-75">{{ __('Toplam kazanç: :t', ['t' => money($user->total_earned)]) }}</div>
        </div>
        <form method="post" action="{{ route('wallet.withdraw') }}" class="card p-4" id="wdform">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Para çek') }}</h2>
            <div class="row g-2 mb-3">
                @foreach ($methods as $key => $m)
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="method" id="m_{{ $key }}" value="{{ $key }}" @checked(old('method', array_key_first($methods)) === $key) data-fields="{{ implode(',', $m['fields']) }}">
                        <label class="btn btn-outline-secondary w-100 text-start small" for="m_{{ $key }}"><i class="bi {{ $m['icon'] }}"></i> {{ $labels[$key] }}<br><span class="text-muted" style="font-size:.75rem">{{ __('En az :m', ['m' => money(setting("wd_{$key}_min"))]) }}@if($key === 'ad_balance' && (float) setting('wd_ad_balance_bonus') > 0) · +%{{ setting('wd_ad_balance_bonus') }} {{ __('bonus') }}@endif</span></label>
                    </div>
                @endforeach
            </div>
            <div class="mb-3"><label class="form-label">{{ __('Tutar') }}</label><input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
            <div data-field="full_name" class="mb-3 d-none"><label class="form-label">{{ __('Hesap sahibinin adı soyadı') }}</label><input name="full_name" class="form-control" value="{{ old('full_name', $user->name) }}"></div>
            <div data-field="iban" class="mb-3 d-none"><label class="form-label">IBAN</label><input name="iban" class="form-control" placeholder="TR00 0000 0000 0000 0000 0000 00" value="{{ old('iban') }}"></div>
            <div data-field="papara_no" class="mb-3 d-none"><label class="form-label">{{ __('Papara numarası') }}</label><input name="papara_no" class="form-control" value="{{ old('papara_no') }}"></div>
            <button class="btn btn-brand w-100">{{ __('Talep oluştur') }}</button>
            <div class="form-text">{{ __('Çekimler 48 saat içinde işlenir. Hediye kodları onaylandığında bu sayfada görünür.') }}</div>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">{{ __('Çekim taleplerim') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($withdrawals as $w)
                    <tr><td>{{ $labels[$w->method] ?? $w->method }}</td><td class="fw-semibold">{{ money($w->amount) }}</td><td>@include('partials.status', ['s' => $w->status])</td>
                        <td>@if ($w->payout_code)<code>{{ $w->payout_code }}</code>@endif @if ($w->admin_note)<div class="text-muted">{{ $w->admin_note }}</div>@endif</td>
                        <td class="text-muted">{{ $w->created_at->format('d.m.Y H:i') }}</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Henüz çekim talebin yok.') }}</td></tr>
                @endforelse
            </table></div>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">{{ __('Hesap hareketleri') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($entries as $e)
                    <tr><td>{{ $e->description }}</td><td class="{{ $e->amount < 0 ? 'text-danger' : 'text-success' }} fw-semibold text-nowrap">{{ $e->amount > 0 ? '+' : '' }}{{ money($e->amount) }}</td><td class="text-muted text-nowrap">{{ $e->created_at->format('d.m.Y H:i') }}</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Henüz hareket yok.') }}</td></tr>
                @endforelse
            </table></div>
        </div>
        <div class="mt-3">{{ $entries->links() }}</div>
    </div>
</div>
@push('scripts')
<script>
function syncFields() {
    const sel = document.querySelector('#wdform input[name=method]:checked');
    const f = sel ? sel.dataset.fields.split(',') : [];
    document.querySelectorAll('#wdform [data-field]').forEach(el => el.classList.toggle('d-none', !f.includes(el.dataset.field)));
}
document.querySelectorAll('#wdform input[name=method]').forEach(r => r.addEventListener('change', syncFields));
syncFields();
</script>
@endpush
@endsection
