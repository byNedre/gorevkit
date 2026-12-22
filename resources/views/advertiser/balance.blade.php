@extends('layouts.app')
@section('title', __('Bakiye Yükle'))
@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4 mb-4 bg-brand text-white"><div class="small opacity-75">{{ __('Reklam bakiyesi') }}</div><div class="display-6 fw-bold">{{ money($user->ad_balance) }}</div></div>
        @if ($cardEnabled)
        <form method="post" action="{{ route('advertiser.balance.card') }}" class="card p-4 mb-4">
            @csrf
            <h2 class="h6 fw-bold"><i class="bi bi-credit-card"></i> {{ __('Kartla anında yükle') }}</h2>
            <div class="input-group mb-2"><input type="number" step="0.01" min="{{ setting('min_deposit') }}" name="amount" class="form-control" placeholder="{{ __('Tutar') }}" required><button class="btn btn-brand">{{ __('Öde') }}</button></div>
            <div class="form-text">{{ __('Bakiye ödeme onaylanınca otomatik eklenir.') }} @if ($cardFee > 0){{ __('Kart komisyonu: %:f', ['f' => $cardFee]) }}@endif</div>
            @if (\App\Services\CardPayments::gateway() === 'shopier')
                <div class="form-text"><i class="bi bi-shield-check"></i> {{ __('Ödeme Shopier güvencesiyle yapılır. Açılan sayfada ürünü satın alman yeterli, sonra bu sayfaya dönebilirsin.') }}</div>
            @endif
        </form>
        @endif
        @if ($shopierPending ?? null)
        <div class="card p-3 mb-4 border-warning">
            <div class="small"><i class="bi bi-hourglass-split text-warning"></i> {{ __(':amount tutarındaki Shopier ödemen bekleniyor.', ['amount' => money($shopierPending->amount)]) }}</div>
            <div class="d-flex gap-2 mt-2">
                <form method="post" action="{{ route('advertiser.balance.shopier-check') }}">@csrf<button class="btn btn-sm btn-brand"><i class="bi bi-arrow-repeat"></i> {{ __('Ödemeyi kontrol et') }}</button></form>
            </div>
        </div>
        @endif
        @if (setting('bank_deposit_enabled', '1') === '1')
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Havale / EFT bilgileri') }}</h2>
            <pre class="bg-light rounded p-3 small mb-0" style="white-space: pre-wrap">{{ setting('bank_info') }}</pre>
            <div class="small text-muted mt-2">{{ __('Açıklamaya kullanıcı adını yaz: :u', ['u' => $user->username]) }}</div>
        </div>
        <form method="post" action="{{ route('advertiser.balance.deposit') }}" class="card p-4">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Ödeme bildirimi') }}</h2>
            <div class="mb-3"><label class="form-label">{{ __('Gönderilen tutar') }}</label><input type="number" step="0.01" min="{{ setting('min_deposit') }}" name="amount" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">{{ __('Gönderen adı soyadı') }}</label><input name="sender_name" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">{{ __('Dekont no / açıklama') }}</label><input name="reference" class="form-control"></div>
            <button class="btn btn-brand w-100">{{ __('Bildirim gönder') }}</button>
            <div class="form-text">{{ __('İpucu: Görev yaparak kazandığın parayı Cüzdan sayfasından anında reklam bakiyesine aktarabilirsin.') }}</div>
        </form>
        @endif
    </div>
    <div class="col-lg-7">
        <div class="card mb-4"><div class="card-header bg-white fw-semibold">{{ __('Ödeme bildirimlerim') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($deposits as $d)
                    <tr><td>{{ money($d->amount) }}<div class="text-muted">{{ in_array($d->method, ['paytr', 'iyzico', 'shopier']) ? __('Kart') : __('Havale') }}</div></td><td>@include('partials.status', ['s' => $d->status])</td><td class="text-muted">{{ $d->admin_note }}</td><td class="text-muted">{{ $d->created_at->format('d.m.Y H:i') }}</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Henüz bildirim yok.') }}</td></tr>
                @endforelse
            </table></div></div>
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Hesap hareketleri') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($entries as $e)
                    <tr><td>{{ $e->description }}</td><td class="{{ $e->amount < 0 ? 'text-danger' : 'text-success' }} fw-semibold text-nowrap">{{ $e->amount > 0 ? '+' : '' }}{{ money($e->amount) }}</td><td class="text-muted text-nowrap">{{ $e->created_at->format('d.m.Y H:i') }}</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Henüz hareket yok.') }}</td></tr>
                @endforelse
            </table></div></div>
        <div class="mt-3">{{ $entries->links() }}</div>
    </div>
</div>
@endsection
