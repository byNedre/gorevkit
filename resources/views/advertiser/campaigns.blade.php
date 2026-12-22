@extends('layouts.app')
@section('title', __('Kampanyalarım'))
@section('content')
<div class="d-flex mb-3"><a href="{{ route('advertiser.campaigns.create') }}" class="btn btn-brand ms-auto"><i class="bi bi-plus-lg"></i> {{ __('Yeni kampanya') }}</a></div>
<div class="card">@include('advertiser._table')</div>
<div class="mt-3">{{ $campaigns->links() }}</div>
@endsection
