@extends('layouts.guest')
@section('title', 'GörevKit Kurulum')
@section('content')
<div class="container py-5" style="max-width: 760px">
    <h1 class="h3 fw-bold">GörevKit kurulum sihirbazı</h1>
    <p class="text-muted">Bilgileri girin, kurulum birkaç saniye içinde tamamlanır. Komut satırı gerekmez.</p>
    @include('partials.flash')
    <div class="card p-4 mb-4">
        <h2 class="h6 fw-bold">1. Sunucu kontrolü</h2>
        <div class="row row-cols-2 row-cols-md-3 g-1 small">
            @foreach ($checks as $label => $pass)
                <div class="col"><i class="bi {{ $pass ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i> {{ $label }}</div>
            @endforeach
        </div>
        @unless ($ok)<div class="alert alert-warning mt-3 mb-0 small">Kırmızı maddeler düzeltilmeden kurulum yapılamaz. Klasör izinleri için hosting panelinizden <code>storage</code> ve <code>bootstrap/cache</code> klasörlerine 755 (gerekirse 775) izni verin.</div>@endunless
    </div>
    <form method="post" action="{{ url('/install') }}" class="card p-4">
        @csrf
        <h2 class="h6 fw-bold">2. Veritabanı (MySQL / MariaDB)</h2>
        <p class="small text-muted">cPanel → MySQL Veritabanları bölümünden bir veritabanı ve kullanıcı oluşturup bilgileri buraya yazın.</p>
        <div class="row g-3 mb-4">
            <div class="col-md-8"><label class="form-label">Sunucu</label><input name="db_host" class="form-control" value="{{ old('db_host', 'localhost') }}" required></div>
            <div class="col-md-4"><label class="form-label">Port</label><input name="db_port" class="form-control" value="{{ old('db_port', 3306) }}" required></div>
            <div class="col-md-4"><label class="form-label">Veritabanı adı</label><input name="db_database" class="form-control" value="{{ old('db_database') }}" required></div>
            <div class="col-md-4"><label class="form-label">Kullanıcı</label><input name="db_username" class="form-control" value="{{ old('db_username') }}" required></div>
            <div class="col-md-4"><label class="form-label">Şifre</label><input type="password" name="db_password" class="form-control"></div>
        </div>
        <h2 class="h6 fw-bold">3. Site</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6"><label class="form-label">Site adı</label><input name="site_name" class="form-control" value="{{ old('site_name', 'GörevSitesi') }}" required></div>
            <div class="col-md-6"><label class="form-label">Site adresi</label><input name="site_url" class="form-control" value="{{ old('site_url', request()->getSchemeAndHttpHost()) }}" required></div>
            <div class="col-md-6"><label class="form-label">Varsayılan dil</label>
                <select name="default_locale" class="form-select">@foreach ($locales as $c => $l)<option value="{{ $c }}">{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Para birimi</label><input name="currency" class="form-control" value="{{ old('currency', 'TL') }}" required></div>
        </div>
        <h2 class="h6 fw-bold">4. Yönetici hesabı</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6"><label class="form-label">Ad soyad</label><input name="admin_name" class="form-control" value="{{ old('admin_name') }}" required></div>
            <div class="col-md-6"><label class="form-label">Kullanıcı adı</label><input name="admin_username" class="form-control" value="{{ old('admin_username', 'admin') }}" required></div>
            <div class="col-md-12"><label class="form-label">E-posta</label><input type="email" name="admin_email" class="form-control" value="{{ old('admin_email') }}" required></div>
            <div class="col-md-6"><label class="form-label">Şifre</label><input type="password" name="admin_password" class="form-control" required minlength="8"></div>
            <div class="col-md-6"><label class="form-label">Şifre tekrar</label><input type="password" name="admin_password_confirmation" class="form-control" required></div>
        </div>
        @if (config('license.server'))
            <div class="mb-3"><label class="form-label">Lisans anahtarı</label><input name="license_key" class="form-control" value="{{ old('license_key') }}" placeholder="XXXX-XXXX-XXXX-XXXX"><div class="form-text">Satın alırken gelen anahtar. Sonradan yönetim panelinden de girilebilir.</div></div>
        @endif
        @if ($cpx = partner_signup('cpx'))
            <div class="card p-3 mb-3 bg-light border-0">
                <div class="fw-bold mb-1"><i class="bi bi-clipboard-data text-brand"></i> Sitenin asıl gelir kaynağı: anketler</div>
                <div class="small text-muted mb-2">Görev olmasa bile üyeler anket doldurarak kazanır, site de her ankette pay alır. Kurulum bitince Yönetim → Offerwall Ağları'ndan bağlarsın. Henüz CPX Research yayıncı hesabın yoksa şimdi açabilirsin (onay birkaç gün sürebilir).</div>
                @include('partials.partner-signup', ['slug' => 'cpx', 'btn' => 'btn btn-sm btn-brand'])
            </div>
        @endif
        <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="demo_data" value="1" id="demo"><label class="form-check-label" for="demo">Örnek kampanyaları ve demo hesapları yükle (demo sitesi için)</label></div>
        <button class="btn btn-brand btn-lg" @unless($ok) disabled @endunless>Kurulumu başlat</button>
    </form>
</div>
@endsection
