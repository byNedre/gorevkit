@extends('layouts.app')
@section('title', __('Hesap Defteri'))
@section('content')
<form class="d-flex gap-2 mb-3">
    <select name="type" class="form-select w-auto"><option value="">{{ __('Tüm türler') }}</option>@foreach ($types as $t)<option @selected(request('type') === $t)>{{ $t }}</option>@endforeach</select>
    <input name="user" value="{{ request('user') }}" class="form-control w-auto" placeholder="{{ __('Kullanıcı ID') }}">
    <button class="btn btn-brand">{{ __('Filtrele') }}</button>
</form>
<div class="card"><div class="table-responsive"><table class="table mb-0 small">
    <thead><tr><th>#</th><th>{{ __('Kullanıcı') }}</th><th>{{ __('Cüzdan') }}</th><th>{{ __('Tür') }}</th><th>{{ __('Açıklama') }}</th><th>{{ __('Tutar') }}</th><th>{{ __('Sonraki bakiye') }}</th><th>{{ __('Tarih') }}</th></tr></thead>
    @foreach ($entries as $e)
        <tr><td>{{ $e->id }}</td><td><a href="{{ route('admin.users.show', $e->user_id) }}">{{ $e->user?->username }}</a></td><td>{{ $e->wallet }}</td><td><code>{{ $e->type }}</code></td><td>{{ $e->description }}</td>
            <td class="{{ $e->amount < 0 ? 'text-danger' : 'text-success' }} text-nowrap">{{ money($e->amount) }}</td><td class="text-nowrap">{{ money($e->balance_after) }}</td><td class="text-muted text-nowrap">{{ $e->created_at->format('d.m.Y H:i') }}</td></tr>
    @endforeach
</table></div></div>
<div class="mt-3">{{ $entries->links() }}</div>
@endsection
