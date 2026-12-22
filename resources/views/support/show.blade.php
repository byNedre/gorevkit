@extends('layouts.app')
@section('title', '#'.$ticket->id.' · '.$ticket->subject)
@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        @foreach ($ticket->messages as $m)
            <div class="card p-3 mb-3 {{ $m->is_staff ? 'border-start border-4 border-success' : '' }}">
                <div class="small text-muted mb-1"><strong>{{ $m->is_staff ? __('Destek ekibi') : $m->user?->username }}</strong> · {{ $m->created_at->format('d.m.Y H:i') }}</div>
                <div>{!! nl2br(e($m->body)) !!}</div>
            </div>
        @endforeach
        @if ($ticket->status !== 'closed' || $admin)
            <form method="post" action="{{ $admin ? route('admin.tickets.reply', $ticket) : route('support.reply', $ticket) }}" class="card p-3">
                @csrf
                <textarea name="body" rows="4" class="form-control mb-2" required placeholder="{{ __('Yanıtın') }}"></textarea>
                <div class="d-flex gap-2 align-items-center">
                    <button class="btn btn-brand">{{ __('Gönder') }}</button>
                    @if ($admin)<label class="small"><input type="checkbox" class="form-check-input" name="close" value="1"> {{ __('Yanıtla ve kapat') }}</label>@endif
                </div>
            </form>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="card p-3 mb-3">
            <div class="small text-muted">{{ __('Durum') }}</div><div class="mb-2">@include('support._status', ['s' => $ticket->status])</div>
            <div class="small text-muted">{{ __('Konu türü') }}</div><div class="mb-2">{{ $labels[$ticket->category] ?? $ticket->category }}</div>
            @if ($admin)<div class="small text-muted">{{ __('Kullanıcı') }}</div><div class="mb-2"><a href="{{ route('admin.users.show', $ticket->user) }}">{{ $ticket->user->username }}</a> @include('partials.trust', ['u' => $ticket->user])</div>@endif
            @foreach ((array) $ticket->meta as $k => $v)
                <div class="small"><span class="text-muted">{{ ['network' => __('Duvar'), 'transaction_id' => __('İşlem no'), 'offer' => __('Teklif'), 'completed_at' => __('Tarih'), 'expected' => __('Beklenen')][$k] ?? $k }}:</span> <span class="user-select-all">{{ $v }}</span></div>
            @endforeach
            @if ($ticket->status !== 'closed')
                <form method="post" action="{{ route('support.close', $ticket) }}" class="mt-3">@csrf<button class="btn btn-sm btn-light">{{ __('Bileti kapat') }}</button></form>
            @endif
        </div>
        @if ($admin && ($conversions ?? collect())->isNotEmpty())
            <div class="card"><div class="card-header bg-white small fw-semibold">{{ __('Kullanıcının son postback kayıtları') }}</div>
                <table class="table table-sm small mb-0">@foreach ($conversions as $c)<tr><td>{{ $c->network?->name }}</td><td class="text-truncate" style="max-width:120px">{{ $c->offer_name }}</td><td>{{ money($c->reward) }}</td><td>{{ $c->created_at->format('d.m') }}</td></tr>@endforeach</table></div>
        @endif
    </div>
</div>
@endsection
