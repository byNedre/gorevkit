@php $t = (int) $u->trust_score; $c = $t >= 60 ? 'success' : ($t >= (int) setting('min_trust_withdraw', 20) ? 'warning' : 'danger'); @endphp
<span class="badge text-bg-{{ $c }}" title="{{ __('Güven puanı') }}"><i class="bi bi-shield"></i> {{ $t }}</span>
