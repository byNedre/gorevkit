@extends('layouts.guest')
@section('title', __('Yeni şifre belirle'))
@section('content')
<div class="container py-5" style="max-width: 440px">
    <div class="card auth-card p-4 p-lg-5">
        <h1 class="h4 fw-bold mb-3">{{ __('Yeni şifre belirle') }}</h1>
        @include('partials.flash')
        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3"><label class="form-label">{{ __('E-posta') }}</label><input type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required></div>
            <div class="mb-3"><label class="form-label">{{ __('Yeni şifre') }}</label><input type="password" name="password" class="form-control" required minlength="8"></div>
            <div class="mb-3"><label class="form-label">{{ __('Yeni şifre tekrar') }}</label><input type="password" name="password_confirmation" class="form-control" required></div>
            <button class="btn btn-brand w-100">{{ __('Şifreyi kaydet') }}</button>
        </form>
    </div>
</div>
@endsection
