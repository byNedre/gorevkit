@extends('layouts.guest')
@section('title', ['terms' => __('Kullanım Şartları'), 'privacy' => __('Gizlilik'), 'faq' => __('Sık Sorulan Sorular')][$page])
@section('content')
<div class="container py-5" style="max-width: 820px">
    <h1 class="h3 fw-bold mb-4">@yield('title')</h1>
    <div class="card p-4">{!! nl2br(e($content ?: __('Bu sayfa henüz düzenlenmedi. Yönetim panelindeki Site Ayarları bölümünden içerik ekleyebilirsiniz.'))) !!}</div>
</div>
@endsection
