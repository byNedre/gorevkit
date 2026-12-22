@extends('layouts.app')
@section('title', __('Yeni destek bileti'))
@section('content')
<form method="post" action="{{ route('support.store') }}" class="card p-4" style="max-width: 760px" id="tform">
    @csrf
    <div class="mb-3"><label class="form-label">{{ __('Konu türü') }}</label>
        <select name="category" class="form-select" id="cat">@foreach ($categories as $k => $l)<option value="{{ $k }}" @selected(old('category', $preset) === $k)>{{ $l }}</option>@endforeach</select></div>
    <div id="missing" class="border rounded-3 p-3 mb-3 bg-light d-none">
        <div class="small text-muted mb-2">{{ __('Ağa itiraz iletebilmemiz için tamamladığın teklifin bilgilerini yaz.') }}</div>
        <div class="row g-2">
            <div class="col-md-6"><label class="form-label small">{{ __('Duvar') }}</label><select name="network" class="form-select">@foreach ($networks as $n)<option value="{{ $n->name }}" @selected(old('network') === $n->name)>{{ $n->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label small">{{ __('Teklif / anket adı') }}</label><input name="offer_name" value="{{ old('offer_name') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label small">{{ __('İşlem no (varsa)') }}</label><input name="transaction_id" value="{{ old('transaction_id') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label small">{{ __('Tamamlama tarihi') }}</label><input type="date" name="completed_at" value="{{ old('completed_at') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label small">{{ __('Beklenen kazanç') }}</label><input type="number" step="0.01" name="expected_amount" value="{{ old('expected_amount') }}" class="form-control"></div>
        </div>
    </div>
    <div class="mb-3"><label class="form-label">{{ __('Başlık') }}</label><input name="subject" value="{{ old('subject') }}" class="form-control" maxlength="150" required></div>
    <div class="mb-3"><label class="form-label">{{ __('Mesajın') }}</label><textarea name="body" rows="6" class="form-control" required>{{ old('body') }}</textarea></div>
    <button class="btn btn-brand">{{ __('Gönder') }}</button>
</form>
@push('scripts')
<script>
const cat = document.getElementById('cat'), box = document.getElementById('missing');
const sync = () => box.classList.toggle('d-none', cat.value !== 'offerwall_missing'); cat.addEventListener('change', sync); sync();
</script>
@endpush
@endsection
