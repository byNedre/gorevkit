{{-- Bir görev duvarı için "Hesap aç" bağlantısı. $slug, isteğe bağlı $btn (sınıf) --}}
@php $ps = partner_signup($slug); @endphp
@if ($ps)
    <a href="{{ $ps['url'] }}" target="_blank" rel="noopener {{ $ps['referral'] ? 'sponsored' : '' }}" class="{{ $btn ?? 'btn btn-sm btn-outline-brand' }}"><i class="bi bi-box-arrow-up-right"></i> {{ __('Yayıncı hesabı aç') }}</a>
    @if ($ps['referral'])
        <div class="form-text"><i class="bi bi-info-circle"></i> {{ __('Bu bağlantı GörevKit geliştiricisinin referans bağlantısıdır. Bu bağlantıyla kayıt olursan geliştirici ağdan komisyon alabilir; scriptin ücretsiz kalmasını sağlayan budur.') }}</div>
    @endif
@endif
