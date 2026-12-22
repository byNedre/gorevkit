@extends('layouts.app')
@section('title', __('Kanıt Denetimi'))
@section('content')
@include('admin._tabs', ['current' => $status, 'tabs' => ['submitted' => __('Onay bekleyen'), 'approved' => __('Onaylanan'), 'rejected' => __('Reddedilen'), 'reserved' => __('Yapılıyor')]])
<form method="post" action="{{ route('admin.claims.review') }}" id="review">
    @csrf
    <div class="card"><div class="table-responsive"><table class="table mb-0">
        @forelse ($claims as $cl)
            <tr>
                @if ($status === 'submitted')<td><input type="checkbox" class="form-check-input" name="ids[]" value="{{ $cl->id }}"></td>@endif
                <td>@if ($cl->proof_image)<a href="{{ route('proof', $cl) }}" target="_blank"><img src="{{ route('proof', $cl) }}" class="proof-thumb" alt=""></a>@endif</td>
                <td><div class="small text-muted">{{ $cl->campaign->taskType->platform->name }} · {{ $cl->campaign->taskType->name }} · {{ __('Görev veren') }}: {{ $cl->campaign->user->username }}</div>
                    <div class="fw-semibold">{{ $cl->campaign->title }}</div>
                    <div class="small"><a href="{{ route('admin.users.show', $cl->user) }}">{{ $cl->user->username }}</a> @include('partials.trust', ['u' => $cl->user]) ({{ $cl->user->approved_tasks }}✓ {{ $cl->user->rejected_tasks }}✗) @if($cl->account_handle) · <i class="bi bi-person-badge"></i> {{ '@'.$cl->account_handle }}@endif · {{ $cl->proof_text }}</div>
                    @if ($cl->reject_reason)<div class="small text-danger">{{ $cl->reject_reason }}</div>@endif</td>
                <td class="small text-muted text-nowrap">{{ ($cl->submitted_at ?? $cl->created_at)->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td class="empty-state"><i class="bi bi-inbox"></i>{{ __('Kayıt yok.') }}</td></tr>
        @endforelse
    </table></div></div>
    @if ($status === 'submitted' && $claims->isNotEmpty())
        <div class="card p-3 mt-3 d-flex flex-md-row gap-2 align-items-md-center">
            <label class="small"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('#review [name=\'ids[]\']').forEach(c => c.checked = this.checked)"> {{ __('Tümünü seç') }}</label>
            <button name="action" value="approve" class="btn btn-success ms-md-auto">{{ __('Seçilenleri onayla') }}</button>
            <input name="reason" class="form-control w-auto" placeholder="{{ __('Red nedeni') }}">
            <button name="action" value="reject" class="btn btn-outline-danger">{{ __('Seçilenleri reddet') }}</button>
        </div>
    @endif
</form>
<div class="mt-3">{{ $claims->links() }}</div>
@endsection
