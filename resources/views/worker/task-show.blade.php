@extends('layouts.app')
@section('title', $claim->campaign->title)
@section('content')
@php $c = $claim->campaign; $t = $c->taskType; @endphp
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-4">
            <div class="d-flex gap-3 align-items-center mb-3">
                @include('partials.platform-icon', ['p' => $t->platform])
                <div><div class="small text-muted">{{ $t->platform->name }} · {{ $t->name }}</div><div class="fw-bold fs-5">{{ $c->title }}</div></div>
                <span class="reward-badge ms-auto fs-6">+{{ money($claim->reward) }}</span>
            </div>
            @if ($claim->status === 'reserved')
                <div class="alert alert-warning small py-2"><i class="bi bi-stopwatch"></i> {{ __('Bu görev :time saatine kadar sana ayrıldı. Süre dolarsa başkasına açılır.', ['time' => $claim->expires_at->format('H:i')]) }}</div>
            @else
                <div class="mb-3">@include('partials.status', ['s' => $claim->status])</div>
            @endif
            <h2 class="h6 fw-bold">{{ __('Adımlar') }}</h2>
            <ol class="mb-3">
                <li>{{ __('Aşağıdaki bağlantıyı aç.') }} <a href="{{ $c->target_url }}" target="_blank" rel="noopener nofollow" class="btn btn-sm btn-outline-brand ms-1"><i class="bi bi-box-arrow-up-right"></i> {{ __('Bağlantıyı aç') }}</a></li>
                <li>{{ __('İstenen işlemi yap: :t', ['t' => $t->name]) }}</li>
                @if ($claim->assigned_comment)<li>{{ __('Sana özel yorum metni:') }}
                    <div class="p-2 bg-light rounded mt-1 d-flex gap-2"><span class="flex-grow-1">{{ $claim->assigned_comment }}</span><button type="button" class="btn btn-sm btn-light" data-copy="{{ $claim->assigned_comment }}"><i class="bi bi-clipboard"></i></button></div></li>@endif
                <li>{{ $autoVerify ? __('"Yaptım, kontrol et" butonuna bas.') : __('Ekran görüntüsünü al ve aşağıdan gönder.') }}</li>
            </ol>
            @if ($c->description)<h2 class="h6 fw-bold">{{ __('Görev verenin notu') }}</h2><div class="small bg-light rounded p-3">{!! nl2br(e($c->description)) !!}</div>@endif
        </div>
    </div>
    <div class="col-lg-5">
        @if ($claim->status === 'reserved')
            @if ($autoVerify)
                @include('partials.auto-verify')
            @endif
            <form method="post" action="{{ route('my-tasks.submit', $claim) }}" enctype="multipart/form-data" class="card p-4">
                @csrf
                <h2 class="h6 fw-bold">{{ __('Kanıt gönder') }}</h2>
                @if ($t->requires_text || $t->text_label)
                    <div class="mb-3"><label class="form-label">{{ $t->text_label ?: __('Açıklama') }} @if($t->requires_text)<span class="text-danger">*</span>@endif</label>
                        <input name="proof_text" class="form-control" value="{{ old('proof_text') }}" @if($t->requires_text) required @endif></div>
                @endif
                <div class="mb-3"><label class="form-label">{{ __('Ekran görüntüsü') }} @if($t->requires_image)<span class="text-danger">*</span>@endif</label>
                    <input type="file" name="proof_image" accept="image/*" class="form-control" @if($t->requires_image) required @endif>
                    <div class="form-text">{{ __('JPG, PNG veya WEBP, en fazla 5 MB.') }}</div></div>
                <button class="btn btn-brand w-100"><i class="bi bi-send"></i> {{ __('Gönder') }}</button>
            </form>
            <form method="post" action="{{ route('my-tasks.cancel', $claim) }}" class="mt-2 text-center" data-confirm="{{ __('Görevi bırakmak istediğine emin misin?') }}">@csrf<button class="btn btn-link btn-sm text-muted">{{ __('Bu görevi bırak') }}</button></form>
        @elseif ($claim->proof_image || $claim->proof_text)
            <div class="card p-4">
                <h2 class="h6 fw-bold">{{ __('Gönderdiğin kanıt') }}</h2>
                @if ($claim->proof_text)<p>{{ $claim->proof_text }}</p>@endif
                @if ($claim->proof_image)<img src="{{ route('proof', $claim) }}" class="img-fluid rounded" alt="">@endif
                @if ($claim->auto_verified)<div class="badge text-bg-success mb-2"><i class="bi bi-patch-check-fill"></i> {{ __('Otomatik doğrulandı') }}</div>@endif
                @if ($claim->reject_reason)<div class="alert alert-danger mt-3 mb-0 small">{{ $claim->reject_reason }}</div>@endif
            </div>
        @endif
    </div>
</div>
@endsection
