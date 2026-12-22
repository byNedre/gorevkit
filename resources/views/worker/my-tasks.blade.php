@extends('layouts.app')
@section('title', __('Görevlerim'))
@section('content')
<ul class="nav nav-pills mb-3 small">
    @foreach (['' => __('Tümü'), 'reserved' => __('Üzerimde'), 'submitted' => __('Onay bekleyen'), 'approved' => __('Onaylanan'), 'rejected' => __('Reddedilen')] as $k => $l)
        <li class="nav-item"><a class="nav-link {{ (string) $status === $k ? 'active bg-brand' : '' }}" href="{{ route('my-tasks.index', array_filter(['status' => $k])) }}">{{ $l }}</a></li>
    @endforeach
</ul>
<div class="card">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>{{ __('Görev') }}</th><th>{{ __('Kazanç') }}</th><th>{{ __('Durum') }}</th><th>{{ __('Tarih') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($claims as $cl)
                <tr>
                    <td><div class="small text-muted">{{ $cl->campaign->taskType->platform->name }} · {{ $cl->campaign->taskType->name }}</div>{{ $cl->campaign->title }}
                        @if ($cl->reject_reason)<div class="small text-danger">{{ $cl->reject_reason }}</div>@endif</td>
                    <td class="text-success fw-semibold">{{ money($cl->reward) }}</td>
                    <td>@include('partials.status', ['s' => $cl->status])</td>
                    <td class="small text-muted">{{ $cl->updated_at->diffForHumans() }}</td>
                    <td>@if ($cl->status === 'reserved')<a href="{{ route('my-tasks.show', $cl) }}" class="btn btn-sm btn-brand">{{ __('Devam et') }}</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-state"><i class="bi bi-clipboard"></i>{{ __('Henüz görev yok.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $claims->links() }}</div>
@endsection
