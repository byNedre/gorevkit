@php
    $u = auth()->user();
    $boss = setting('feature_town') === '1' ? \App\Models\BossEvent::current() : null;
@endphp
@if (setting('feature_wheel') === '1' || setting('feature_chat') === '1' || $boss)
<div class="card p-3 h-100">
    <div class="fw-semibold mb-2"><i class="bi bi-stars text-warning"></i> {{ __('Topluluk') }}</div>
    @if ($boss)
        <a href="{{ route('town') }}" class="d-flex align-items-center gap-2 text-decoration-none text-body py-1 border-bottom">
            <span class="fs-4">{{ $boss->emoji }}</span><span class="flex-grow-1">{{ __(':b saldırıda! Görev yaparak hasar ver.', ['b' => $boss->name]) }}</span><i class="bi bi-chevron-right"></i></a>
    @endif
    @if (setting('feature_wheel') === '1')
        <a href="{{ route('wheel') }}" class="d-flex align-items-center gap-2 text-decoration-none text-body py-1 border-bottom">
            <i class="bi bi-key-fill text-warning fs-5"></i><span class="flex-grow-1">{{ $u->wheel_keys > 0 ? __(':n anahtarın var, çarkı çevir!', ['n' => $u->wheel_keys]) : __('Görev yap, anahtar kazan, çarkı çevir.') }}</span><i class="bi bi-chevron-right"></i></a>
    @endif
    @if (setting('feature_chat') === '1')
        <a href="{{ route('chat') }}" class="d-flex align-items-center gap-2 text-decoration-none text-body py-1">
            <i class="bi bi-chat-dots text-primary fs-5"></i><span class="flex-grow-1">{{ __('Ekiplere katıl, sohbete gel.') }}</span><i class="bi bi-chevron-right"></i></a>
    @endif
</div>
@endif
