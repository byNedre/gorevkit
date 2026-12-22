@extends('layouts.app')
@section('title', __('Çeviriler'))
@section('content')
<form class="d-flex gap-2 mb-3">
    <select name="locale" class="form-select w-auto" onchange="this.form.submit()">@foreach ($locales as $c => $l)<option value="{{ $c }}" @selected($locale === $c)>{{ $l }}</option>@endforeach</select>
    <input name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Metin ara') }}"><button class="btn btn-light">{{ __('Ara') }}</button>
</form>
<p class="small text-muted">{{ __('Sitedeki her metni buradan değiştirebilirsiniz. Değişiklikler güncellemelerde korunur. Boş bırakılan alan varsayılan metne döner.') }}</p>
<form method="post" action="{{ route('admin.translations.save') }}">
    @csrf<input type="hidden" name="locale" value="{{ $locale }}">
    <div class="card"><div class="table-responsive"><table class="table mb-0 small">
        <thead><tr><th style="width:45%">{{ __('Kaynak metin') }}</th><th>{{ __('Görünen metin') }}</th></tr></thead>
        @foreach ($keys as $k)
            @php $h = md5($k); $default = $base[$k] ?? $k; @endphp
            <tr><td class="text-muted">{{ $k }}</td><td>
                <input type="hidden" name="t[{{ $h }}][k]" value="{{ $k }}">
                <textarea name="t[{{ $h }}][v]" rows="1" class="form-control form-control-sm {{ isset($over[$k]) ? 'border-warning' : '' }}">{{ $over[$k] ?? $default }}</textarea></td></tr>
        @endforeach
    </table></div></div>
    <button class="btn btn-brand mt-3 position-sticky bottom-0">{{ __('Çevirileri kaydet') }}</button>
</form>
@endsection
