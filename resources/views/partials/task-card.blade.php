<div class="card p-3 h-100 task-card">
    <div class="d-flex gap-3 align-items-start">
        @include('partials.platform-icon', ['p' => $c->taskType->platform])
        <div class="flex-grow-1 min-w-0">
            <div class="small text-muted">{{ $c->taskType->platform->name }} · {{ $c->taskType->name }}@if($c->requires_account && setting('feature_social_accounts') === '1') · <span class="text-warning-emphasis"><i class="bi bi-person-badge"></i> {{ __('Hesap gerekli') }}</span>@endif@php $avp = \App\Services\AutoVerifyService::provider($c->taskType->auto_verify); @endphp @if ($avp && $c->verify_target !== '-' && setting($avp === 'google' ? 'verify_youtube_enabled' : 'verify_telegram_enabled') === '1') · <span class="text-success fw-semibold"><i class="bi bi-lightning-charge-fill"></i> {{ __('Anında onay') }}</span>@endif</div>
            <div class="fw-semibold text-truncate" title="{{ $c->title }}">{{ $c->title }}</div>
            <div class="small text-muted"><i class="bi bi-people"></i> {{ __(':n kişilik yer kaldı', ['n' => $c->remaining()]) }}</div>
        </div>
        <span class="reward-badge">+{{ money($c->worker_reward) }}</span>
    </div>
    <div class="d-flex gap-2 mt-3">
        <form method="post" action="{{ route('tasks.claim', $c) }}" class="flex-grow-1">@csrf<button class="btn btn-brand btn-sm w-100"><i class="bi bi-hand-index"></i> {{ __('Görevi al') }}</button></form>
        <form method="post" action="{{ route('tasks.hide', $c) }}">@csrf<button class="btn btn-light btn-sm" title="{{ __('Bu görevi gizle') }}"><i class="bi bi-eye-slash"></i></button></form>
    </div>
</div>
