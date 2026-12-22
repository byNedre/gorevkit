@extends('layouts.app')
@section('title', __('Duyurular'))
@section('content')
@foreach ($items->push(new \App\Models\Announcement(['audience' => 'all', 'is_active' => true])) as $a)
    <form method="post" action="{{ route('admin.announcements.save', $a->exists ? $a : null) }}" class="card p-3 mb-3">
        @csrf
        <div class="row g-2">
            <div class="col-md-5"><input name="title_tr" value="{{ $a->title_tr }}" class="form-control form-control-sm" placeholder="{{ __('Başlık (TR)') }}" required></div>
            <div class="col-md-5"><input name="title_en" value="{{ $a->title_en }}" class="form-control form-control-sm" placeholder="Title (EN)"></div>
            <div class="col-md-2"><select name="audience" class="form-select form-select-sm">@foreach (['all' => __('Herkes'), 'worker' => __('Görev yapan'), 'advertiser' => __('Görev veren')] as $k => $l)<option value="{{ $k }}" @selected($a->audience === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-6"><textarea name="body_tr" rows="2" class="form-control form-control-sm" placeholder="{{ __('Metin (TR)') }}">{{ $a->body_tr }}</textarea></div>
            <div class="col-md-6"><textarea name="body_en" rows="2" class="form-control form-control-sm" placeholder="Text (EN)">{{ $a->body_en }}</textarea></div>
        </div>
        <div class="d-flex gap-2 align-items-center mt-2">
            <label class="small"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($a->is_active)> {{ __('Yayında') }}</label>
            @if ($a->exists)<label class="small text-danger"><input type="checkbox" name="delete" value="1" class="form-check-input"> {{ __('Sil') }}</label>@endif
            <button class="btn btn-sm btn-brand ms-auto">{{ $a->exists ? __('Kaydet') : __('Ekle') }}</button>
        </div>
    </form>
@endforeach
@endsection
