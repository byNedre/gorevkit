<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@hasSection('title')@yield('title') · @endif{{ setting('site_name') }}</title>
@if (setting('feature_pwa') === '1' && is_installed())
<link rel="manifest" href="{{ route('manifest') }}">
<meta name="theme-color" content="{{ setting('primary_color', '#5b3df5') }}">
<link rel="apple-touch-icon" href="{{ asset(setting('pwa_icon_path') ?: 'assets/img/icon-192.png') }}">
@endif
@if (setting('favicon_path'))<link rel="icon" href="{{ asset(setting('favicon_path')) }}">@endif
<link rel="stylesheet" href="{{ asset_v('assets/css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/app.css') }}">
<style>:root{--brand: {{ setting('primary_color', '#5b3df5') }};}</style>
