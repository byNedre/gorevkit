@extends('layouts.app')
@section('title', __('Kartla ödeme'))
@section('content')
<div class="card p-3" style="max-width: 720px">
    <div class="small text-muted mb-2">{{ __('Ödenecek tutar: :t · Bakiyene geçecek: :a', ['t' => money($total), 'a' => money($deposit->amount)]) }}</div>
    <script src="https://www.paytr.com/js/iframeResizer.min.js"></script>
    <iframe src="https://www.paytr.com/odeme/guvenli/{{ $token }}" id="paytriframe" frameborder="0" scrolling="no" style="width: 100%; min-height: 600px"></iframe>
    <script>iFrameResize({}, '#paytriframe');</script>
</div>
@endsection
