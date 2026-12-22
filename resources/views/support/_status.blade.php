@php [$c, $l] = ['open' => ['warning', __('Yanıt bekliyor')], 'answered' => ['success', __('Yanıtlandı')], 'closed' => ['secondary', __('Kapalı')]][$s] ?? ['light', $s]; @endphp
<span class="badge text-bg-{{ $c }}">{{ $l }}</span>
