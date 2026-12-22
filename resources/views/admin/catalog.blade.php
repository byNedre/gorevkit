@extends('layouts.app')
@section('title', __('Platform ve Görev Türleri'))
@section('content')
<p class="text-muted small">{{ __('Yeni bir sosyal ağ veya görev türü eklemek için koda gerek yok. Simgeler için Bootstrap Icons adlarını kullanın (örn. bi-instagram).') }}</p>
@foreach ($platforms as $p)
    <div class="card mb-3">
        <form method="post" action="{{ route('admin.catalog.platform', $p) }}" class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
            @csrf
            @include('partials.platform-icon', ['p' => $p])
            <input name="name" value="{{ $p->name }}" class="form-control form-control-sm fw-semibold" style="max-width:180px">
            <input name="icon" value="{{ $p->icon }}" class="form-control form-control-sm" style="max-width:140px">
            <input type="color" name="color" value="{{ $p->color }}" class="form-control form-control-color form-control-sm">
            <input type="number" name="sort" value="{{ $p->sort }}" class="form-control form-control-sm" style="max-width:70px" title="{{ __('Sıra') }}">
            <label class="small"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($p->is_active)> {{ __('Aktif') }}</label>
            <button class="btn btn-sm btn-light ms-auto">{{ __('Kaydet') }}</button>
        </form>
        <div class="table-responsive"><table class="table mb-0 small">
            <thead><tr><th>{{ __('Ad (TR)') }}</th><th>{{ __('Ad (EN)') }}</th><th>{{ __('En düşük fiyat') }}</th><th>{{ __('Metin alanı (TR / EN)') }}</th><th>{{ __('Kanıt') }}</th><th></th></tr></thead>
            @foreach ($p->taskTypes as $t)
                <tr><form method="post" action="{{ route('admin.catalog.type', $t) }}">@csrf<input type="hidden" name="platform_id" value="{{ $p->id }}">
                    <td><input name="name_tr" value="{{ $t->name_tr }}" class="form-control form-control-sm"></td>
                    <td><input name="name_en" value="{{ $t->name_en }}" class="form-control form-control-sm"></td>
                    <td><input type="number" step="0.01" name="min_price" value="{{ $t->min_price }}" class="form-control form-control-sm" style="width:90px"></td>
                    <td><input name="text_label_tr" value="{{ $t->text_label_tr }}" class="form-control form-control-sm mb-1"><input name="text_label_en" value="{{ $t->text_label_en }}" class="form-control form-control-sm"></td>
                    <td class="text-nowrap"><label><input type="checkbox" name="requires_image" value="1" class="form-check-input" @checked($t->requires_image)> {{ __('Görsel') }}</label><br><label><input type="checkbox" name="requires_text" value="1" class="form-check-input" @checked($t->requires_text)> {{ __('Metin') }}</label><br><label><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($t->is_active)> {{ __('Aktif') }}</label></td>
                    <td><button class="btn btn-sm btn-light">{{ __('Kaydet') }}</button></td>
                </form></tr>
            @endforeach
            <tr class="table-light"><form method="post" action="{{ route('admin.catalog.type') }}">@csrf<input type="hidden" name="platform_id" value="{{ $p->id }}">
                <td><input name="name_tr" class="form-control form-control-sm" placeholder="{{ __('Yeni tür') }}" required></td>
                <td><input name="name_en" class="form-control form-control-sm" placeholder="New type" required></td>
                <td><input type="number" step="0.01" name="min_price" value="1" class="form-control form-control-sm" style="width:90px"></td>
                <td><input name="text_label_tr" class="form-control form-control-sm mb-1" placeholder="Kullanıcı adın"><input name="text_label_en" class="form-control form-control-sm" placeholder="Your username"></td>
                <td class="text-nowrap"><label><input type="checkbox" name="requires_image" value="1" class="form-check-input" checked> {{ __('Görsel') }}</label><br><label><input type="checkbox" name="requires_text" value="1" class="form-check-input"> {{ __('Metin') }}</label><input type="hidden" name="is_active" value="1"></td>
                <td><button class="btn btn-sm btn-brand">{{ __('Ekle') }}</button></td>
            </form></tr>
        </table></div>
    </div>
@endforeach
<form method="post" action="{{ route('admin.catalog.platform') }}" class="card p-3 d-flex flex-row flex-wrap gap-2 align-items-center">
    @csrf
    <strong class="small">{{ __('Yeni platform') }}</strong>
    <input name="name" class="form-control form-control-sm" style="max-width:180px" placeholder="{{ __('Ad') }}" required>
    <input name="icon" class="form-control form-control-sm" style="max-width:140px" value="bi-globe">
    <input type="color" name="color" value="#6c757d" class="form-control form-control-color form-control-sm">
    <input type="hidden" name="is_active" value="1">
    <button class="btn btn-sm btn-brand">{{ __('Ekle') }}</button>
</form>
@endsection
