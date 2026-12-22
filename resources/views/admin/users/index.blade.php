@extends('layouts.app')
@section('title', __('Kullanıcılar'))
@section('content')
<form class="d-flex gap-2 mb-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Kullanıcı adı, e-posta, IP veya ID') }}">
    <select name="filter" class="form-select w-auto"><option value="">{{ __('Tümü') }}</option><option value="banned" @selected(request('filter') === 'banned')>{{ __('Yasaklı') }}</option></select>
    <button class="btn btn-brand">{{ __('Ara') }}</button></form>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>ID</th><th>{{ __('Kullanıcı') }}</th><th>{{ __('Kazanç') }}</th><th>{{ __('Reklam') }}</th><th>{{ __('Görev') }}</th><th>IP</th><th>{{ __('Kayıt') }}</th></tr></thead>
    @foreach ($users as $u)
        <tr>
            <td>{{ $u->id }}</td>
            <td><a href="{{ route('admin.users.show', $u) }}" class="fw-semibold">{{ $u->username }}</a> @if($u->isAdmin())<span class="badge text-bg-dark">admin</span>@endif @if($u->is_banned)<span class="badge text-bg-danger">{{ __('Yasaklı') }}</span>@endif @include('partials.trust', ['u' => $u])<div class="small text-muted">{{ $u->email }}</div></td>
            <td class="{{ $u->earn_balance < 0 ? 'text-danger' : '' }}">{{ money($u->earn_balance) }}</td>
            <td>{{ money($u->ad_balance) }}</td>
            <td class="small"><span class="text-success">{{ $u->approved_tasks }}</span> / <span class="text-danger">{{ $u->rejected_tasks }}</span></td>
            <td class="small text-muted">{{ $u->last_ip }}</td>
            <td class="small text-muted">{{ $u->created_at->format('d.m.Y') }}</td>
        </tr>
    @endforeach
</table></div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
