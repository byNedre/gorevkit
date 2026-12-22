@extends('layouts.app')
@section('title', __('Genel Bakış'))
@section('content')
@php $surveyLive = \App\Models\OfferwallNetwork::where('is_active', true)->where('category', 'surveys')->exists(); @endphp
@unless ($surveyLive)
    <div class="card p-4 mb-4 border-0" style="background: linear-gradient(135deg, #fff7e6, #fdeaf3)">
        <div class="d-flex flex-wrap gap-3 align-items-start">
            <span class="fs-1">📋</span>
            <div class="flex-grow-1">
                <h2 class="h5 fw-bold mb-1">{{ __('Sitenin gelir kaynağını bağla: anket duvarı') }}</h2>
                <p class="small text-muted mb-2">{{ __('Henüz açık bir anket duvarı yok. Üyeler görev bitince anketle kazanmaya devam eder, site de her ankette pay alır. Üç adım:') }}</p>
                <ol class="small mb-3">
                    <li>{{ __('CPX Research\'te yayıncı hesabı aç ve siteni ekle.') }}</li>
                    <li>{{ __('Onaylanınca App ID ve gizli anahtarı Offerwall Ağları sayfasına gir, postback adresini CPX paneline yapıştır.') }}</li>
                    <li>{{ __('"Kullanıcılara göster" kutusunu işaretleyip kaydet.') }}</li>
                </ol>
                <div class="d-flex flex-wrap gap-2 align-items-start">
                    <a href="{{ route('admin.offerwalls') }}" class="btn btn-sm btn-light"><i class="bi bi-gear"></i> {{ __('Offerwall Ağları') }}</a>
                    <div>@include('partials.partner-signup', ['slug' => 'cpx', 'btn' => 'btn btn-sm btn-brand'])</div>
                </div>
            </div>
        </div>
    </div>
@endunless
<div class="row g-3 mb-4">
    @foreach ([
        [__('Üye'), $stats['users'].' (+'.$stats['users_today'].')', 'bi-people', 'primary', route('admin.users.index')],
        [__('Onay bekleyen kampanya'), $stats['pending_campaigns'], 'bi-megaphone', 'warning', route('admin.campaigns.index')],
        [__('Onay bekleyen kanıt'), $stats['pending_claims'], 'bi-image', 'info', route('admin.claims.index')],
        [__('Bekleyen çekim'), $stats['pending_withdrawals'].' · '.money($stats['pending_withdrawals_sum']), 'bi-cash-stack', 'danger', route('admin.withdrawals.index')],
        [__('Bekleyen bakiye yükleme'), $stats['pending_deposits'], 'bi-bank', 'success', route('admin.deposits.index')],
        [__('Yayındaki kampanya'), $stats['active_campaigns'], 'bi-broadcast', 'secondary', route('admin.campaigns.index', ['status' => 'active'])],
        [__('Bugün ödenen kazanç'), money($stats['paid_today']), 'bi-graph-up', 'primary', route('admin.ledger')],
        [__('Bugün offerwall'), money($stats['offerwall_today']), 'bi-controller', 'info', route('admin.offerwalls')],
        [__('Yanıt bekleyen bilet'), $stats['open_tickets'], 'bi-life-preserver', 'warning', route('admin.tickets.index')],
        [__('Açık güvenlik işareti'), $stats['open_signals'], 'bi-shield-exclamation', 'danger', route('admin.fraud')],
    ] as [$l, $v, $i, $c, $href])
        <div class="col-6 col-xl-3"><a href="{{ $href }}" class="card p-3 stat text-decoration-none text-body"><div class="d-flex gap-3 align-items-center">
            <div class="icon bg-{{ $c }}-subtle text-{{ $c }}"><i class="bi {{ $i }}"></i></div>
            <div><div class="small text-muted">{{ $l }}</div><div class="fw-bold fs-5">{{ $v }}</div></div>
        </div></a></div>
    @endforeach
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4">
            <h2 class="h6 fw-bold">{{ __('Kasa durumu') }}</h2>
            <ul class="list-unstyled mb-0">
                <li class="d-flex justify-content-between py-1"><span>{{ __('Kullanıcıların çekilebilir bakiyesi') }}</span><strong>{{ money($stats['earn_liability']) }}</strong></li>
                <li class="d-flex justify-content-between py-1"><span>{{ __('Görev verenlerin reklam bakiyesi') }}</span><strong>{{ money($stats['ad_liability']) }}</strong></li>
                <li class="d-flex justify-content-between py-1"><span>{{ __('Kazanılan toplam komisyon') }}</span><strong class="text-success">{{ money($stats['commission_total']) }}</strong></li>
            </ul>
            <div class="small text-muted mt-2">{{ __('İlk iki satır sitenin borcudur: kasada en az bu kadar para bulunmalı.') }}</div>
        </div>
        <div class="card p-4 mt-4">
            <h2 class="h6 fw-bold">{{ __('Zamanlanmış görevler (cron)') }}</h2>
            <p class="small text-muted">{{ __('cPanel → Cron Jobs bölümüne 5 dakikada bir çalışacak şekilde ekleyin:') }}</p>
            <code class="small d-block bg-light p-2 rounded text-break">wget -q -O /dev/null {{ url('/cron/'.setting('cron_token')) }}</code>
            <div class="small text-muted mt-1">{{ __('Sunucuda wget yoksa:') }} <code class="text-break">curl -s {{ url('/cron/'.setting('cron_token')) }} &gt; /dev/null</code></div>
            <div class="small text-muted mt-2">{{ __('Cron kurulmasa da site ziyaret edildikçe bakım işleri çalışır.') }}</div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Son yönetici işlemleri') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($logs as $l)
                    <tr><td>{{ $l->user?->username ?? '-' }}</td><td><code>{{ $l->action }}</code></td><td class="text-muted">{{ $l->created_at->diffForHumans() }}</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Kayıt yok.') }}</td></tr>
                @endforelse
            </table></div></div>
    </div>
</div>
@if ($showSupport ?? false)
<div class="card p-3 mt-4 border-0 bg-light"><div class="d-flex flex-wrap align-items-center gap-3">
    <span class="fs-3">💜</span>
    <div class="flex-grow-1 small" style="min-width:240px">
        <div class="fw-bold">{{ __(':p işine yaradı mı?', ['p' => config('partners.product')]) }}</div>
        <div class="text-muted">{{ __(':p ücretsizdir ve öyle kalacak. Beğendiysen :price destek paketiyle geliştirilmesine katkıda bulunabilirsin. Paket ek özellik veya destek hizmeti içermez.', ['p' => config('partners.product'), 'price' => config('partners.support.price')]) }}</div>
    </div>
    <a href="{{ config('partners.support.url') }}" target="_blank" rel="noopener" class="btn btn-sm btn-brand"><i class="bi bi-heart"></i> {{ __('Destek ol (:price)', ['price' => config('partners.support.price')]) }}</a>
    <form method="post" action="{{ route('admin.support.dismiss') }}">@csrf<button class="btn btn-sm btn-link text-muted text-decoration-none" title="{{ __('Bir daha gösterme') }}">{{ __('Kapat') }}</button></form>
</div></div>
@endif
@endsection
