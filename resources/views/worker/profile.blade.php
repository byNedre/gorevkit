@extends('layouts.app')
@section('title', __('Profil'))
@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <form method="post" action="{{ route('profile.update') }}" class="card p-4">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Profil bilgileri') }}</h2>
            <p class="small text-muted">{{ __('Şehir ve cinsiyet bilgin, sana özel görevlerin ve anketlerin gösterilmesini sağlar.') }}</p>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">{{ __('Ad soyad') }}</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                <div class="col-md-6"><label class="form-label">{{ __('Kullanıcı adı') }}</label><input class="form-control" value="{{ $user->username }}" disabled></div>
                <div class="col-md-6"><label class="form-label">{{ __('E-posta') }}</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                <div class="col-md-6"><label class="form-label">{{ __('Telefon') }}</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                <div class="col-md-4"><label class="form-label">{{ __('Şehir') }}</label><input name="city" class="form-control" value="{{ old('city', $user->city) }}"></div>
                <div class="col-md-4"><label class="form-label">{{ __('Cinsiyet') }}</label>
                    <select name="gender" class="form-select"><option value="">-</option>
                        @foreach (['male' => __('Erkek'), 'female' => __('Kadın'), 'other' => __('Diğer')] as $k => $l)<option value="{{ $k }}" @selected(old('gender', $user->gender) === $k)>{{ $l }}</option>@endforeach
                    </select></div>
                <div class="col-md-4"><label class="form-label">{{ __('Doğum tarihi') }}</label><input type="date" name="birth_date" class="form-control" value="{{ old('birth_date', $user->birth_date?->format('Y-m-d')) }}"></div>
            </div>
            <button class="btn btn-brand mt-3">{{ __('Kaydet') }}</button>
        </form>
        @php $avs = app(\App\Services\AutoVerifyService::class); @endphp
        @if ($avs->googleEnabled() || $avs->telegramEnabled())
            <div class="card p-4 mt-4" id="linked">
                <h2 class="h6 fw-bold"><i class="bi bi-lightning-charge-fill text-success"></i> {{ __('Anında onay için bağlı hesaplar') }}</h2>
                <p class="small text-muted">{{ __('Bağladığın hesaplarla YouTube ve Telegram görevleri ekran görüntüsü olmadan, anında onaylanır.') }}</p>
                @foreach (['google' => ['YouTube', 'bi-youtube', '#FF0000', $avs->googleEnabled()], 'telegram' => ['Telegram', 'bi-telegram', '#229ED9', $avs->telegramEnabled()]] as $prov => [$label, $icon, $color, $on])
                    @continue(! $on)
                    @php $lnk = $avs->link($user, $prov); @endphp
                    <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                        <i class="bi {{ $icon }} fs-5" style="color: {{ $color }}"></i><span class="fw-semibold">{{ $label }}</span>
                        @if ($lnk)
                            <span class="text-muted">{{ $lnk->display_name }}</span>
                            <form method="post" action="{{ route('connect.remove', $prov) }}" class="ms-auto">@csrf<button class="btn btn-sm btn-link text-danger">{{ __('Kaldır') }}</button></form>
                        @elseif ($prov === 'google')
                            <a href="{{ route('connect.google') }}" class="btn btn-sm btn-outline-danger ms-auto">{{ __('Bağla') }}</a>
                        @else
                            <span class="ms-auto"><script async src="https://telegram.org/js/telegram-widget.js?22" data-telegram-login="{{ ltrim(setting('telegram_bot_username'), '@') }}" data-size="small" data-auth-url="{{ route('connect.telegram.callback') }}"></script></span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
        @if (setting('feature_social_accounts') === '1')
            @php $accounts = $user->socialAccounts()->with('platform')->get(); $platforms = \App\Models\Platform::where('is_active', true)->orderBy('sort')->get(); @endphp
            <div class="card p-4 mt-4" id="social">
                <h2 class="h6 fw-bold">{{ __('Sosyal medya hesaplarım') }}</h2>
                <p class="small text-muted">{{ __('Bazı görevler bağlı hesap ister. Görev veren, işlemi bu hesap adından kontrol eder. Bir hesap yalnızca bir üyeye kayıtlı olabilir.') }}</p>
                @foreach ($accounts as $a)
                    <div class="d-flex align-items-center gap-2 py-1 border-bottom">
                        <i class="bi {{ $a->platform->icon }}" style="color: {{ $a->platform->color }}"></i>
                        <span class="fw-semibold">{{ $a->platform->name }}</span><span class="text-muted">{{ '@'.$a->handle }}</span>
                        <form method="post" action="{{ route('social.remove', $a) }}" class="ms-auto">@csrf<button class="btn btn-sm btn-link text-danger">{{ __('Kaldır') }}</button></form>
                    </div>
                @endforeach
                <form method="post" action="{{ route('social.add') }}" class="d-flex gap-2 mt-3">@csrf
                    <select name="platform_id" class="form-select w-auto">@foreach ($platforms as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                    <input name="handle" class="form-control" placeholder="{{ __('kullanıcı adı veya profil bağlantısı') }}" required>
                    <button class="btn btn-brand">{{ __('Ekle') }}</button>
                </form>
            </div>
        @endif
    </div>
    <div class="col-lg-5">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Doğrulamalar') }}</h2>
            <div class="d-flex justify-content-between py-1"><span><i class="bi bi-envelope"></i> {{ __('E-posta') }}</span>
                @if ($user->email_verified_at)<span class="badge text-bg-success">{{ __('Doğrulandı') }}</span>
                @else<form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn btn-sm btn-outline-brand">{{ __('Doğrulama bağlantısı gönder') }}</button></form>@endif</div>
            <div class="d-flex justify-content-between py-1"><span><i class="bi bi-phone"></i> {{ __('Telefon') }}</span>
                @if ($user->phone_verified_at)<span class="badge text-bg-success">{{ __('Doğrulandı') }} · {{ $user->phone }}</span>
                @else<span class="badge text-bg-secondary">{{ __('Doğrulanmadı') }}</span>@endif</div>
            @if (! $user->phone_verified_at && in_array(setting('sms_provider'), ['netgsm', 'http', 'log']))
                <form method="post" action="{{ route('phone.send') }}" class="input-group input-group-sm mt-2">@csrf
                    <span class="input-group-text">+90</span><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" placeholder="5XX XXX XX XX" required>
                    <button class="btn btn-outline-brand">{{ __('Kod gönder') }}</button></form>
                @if (session('phone_code_sent'))
                    <form method="post" action="{{ route('phone.verify') }}" class="input-group input-group-sm mt-2">@csrf
                        <input name="code" class="form-control" inputmode="numeric" maxlength="6" placeholder="{{ __('6 haneli kod') }}" required autofocus>
                        <button class="btn btn-brand">{{ __('Doğrula') }}</button></form>
                @endif
            @endif
            @if (setting('require_phone_for_withdraw') === '1')<div class="form-text">{{ __('Para çekmek için telefon doğrulaması gerekir.') }}</div>@endif
        </div>
        <form method="post" action="{{ route('profile.password') }}" class="card p-4">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Şifre değiştir') }}</h2>
            <div class="mb-2"><label class="form-label">{{ __('Mevcut şifre') }}</label><input type="password" name="current_password" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">{{ __('Yeni şifre') }}</label><input type="password" name="password" class="form-control" required minlength="8"></div>
            <div class="mb-3"><label class="form-label">{{ __('Yeni şifre tekrar') }}</label><input type="password" name="password_confirmation" class="form-control" required></div>
            <button class="btn btn-outline-brand">{{ __('Şifreyi değiştir') }}</button>
        </form>
    </div>
</div>
@endsection
