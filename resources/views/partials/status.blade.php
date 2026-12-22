@php
    $map = [
        'reserved' => ['warning', __('Üzerinde')], 'submitted' => ['info', __('Onay bekliyor')], 'approved' => ['success', __('Onaylandı')],
        'rejected' => ['danger', __('Reddedildi')], 'expired' => ['secondary', __('Süresi doldu')], 'cancelled' => ['secondary', __('Bırakıldı')],
        'pending' => ['warning', __('Bekliyor')], 'active' => ['success', __('Yayında')], 'paused' => ['secondary', __('Durduruldu')],
        'completed' => ['primary', __('Tamamlandı')], 'paid' => ['success', __('Ödendi')], 'credited' => ['success', __('Yüklendi')],
        'reversed' => ['danger', __('Geri alındı')],
    ];
    [$cls, $label] = $map[$s] ?? ['light', $s];
@endphp
<span class="badge text-bg-{{ $cls }}">{{ $label }}</span>
