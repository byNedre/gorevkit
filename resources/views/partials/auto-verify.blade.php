{{-- Otomatik kontrol kutusu: $claim (reserved) --}}
@php
    $av = app(\App\Services\AutoVerifyService::class);
    $avType = $claim->campaign->taskType->auto_verify;
    $avProvider = \App\Services\AutoVerifyService::provider($avType);
    $avLink = $av->link(auth()->user(), $avProvider);
@endphp
<div class="card p-4 mb-3 auto-verify-card">
    <div class="d-flex align-items-center gap-2 mb-2">
        <span class="badge text-bg-success"><i class="bi bi-lightning-charge-fill"></i> {{ __('Anında onay') }}</span>
        <h2 class="h6 fw-bold mb-0">{{ __('Otomatik kontrol') }}</h2>
    </div>
    <p class="small text-muted mb-3">{{ __('Ekran görüntüsü gerekmez. İşlemi yaptıktan sonra butona bas, sistem kontrol etsin ve kazancın hemen yatsın.') }}</p>
    @if (! $avLink)
        @if ($avProvider === 'google')
            <a href="{{ route('connect.google') }}" class="btn btn-danger w-100"><i class="bi bi-youtube"></i> {{ __('YouTube hesabını bağla') }}</a>
            <div class="form-text">{{ __('Yalnız abonelik ve beğenilerini okuma izni istenir; senin adına hiçbir şey yapılmaz.') }}</div>
        @else
            <div class="text-center">
                <script async src="https://telegram.org/js/telegram-widget.js?22" data-telegram-login="{{ ltrim(setting('telegram_bot_username'), '@') }}" data-size="large" data-radius="12"
                    data-auth-url="{{ route('connect.telegram.callback', ['back' => route('my-tasks.show', $claim)]) }}"></script>
            </div>
            <div class="form-text text-center">{{ __('Telegram hesabını bir kez bağlaman yeterli.') }}</div>
        @endif
    @else
        <div class="small mb-2"><i class="bi bi-check-circle-fill text-success"></i> {{ __('Bağlı hesap:') }} <strong>{{ $avLink->display_name }}</strong></div>
        <form method="post" action="{{ route('my-tasks.verify', $claim) }}">@csrf
            <button class="btn btn-success w-100 btn-lg"><i class="bi bi-patch-check-fill"></i> {{ __('Yaptım, kontrol et') }}</button>
        </form>
    @endif
</div>
<div class="text-center small text-muted mb-2">{{ __('ya da ekran görüntüsüyle gönder (elle onaylanır)') }}</div>
