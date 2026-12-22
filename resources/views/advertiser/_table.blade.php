<div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>{{ __('Kampanya') }}</th><th>{{ __('İlerleme') }}</th><th>{{ __('Birim fiyat') }}</th><th>{{ __('Durum') }}</th><th></th></tr></thead>
    @forelse ($campaigns as $c)
        <tr>
            <td><div class="small text-muted">{{ $c->taskType->platform->name }} · {{ $c->taskType->name }}</div><a href="{{ route('advertiser.campaigns.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->title }}</a></td>
            <td style="min-width:140px"><div class="small">{{ $c->completed_count }} / {{ $c->quantity }}</div><div class="progress" style="height:6px"><div class="progress-bar bg-brand" style="width: {{ $c->progressPercent() }}%"></div></div></td>
            <td>{{ money($c->unit_price) }}</td>
            <td>@include('partials.status', ['s' => $c->status])
                @if (($c->review_count ?? 0) > 0)<span class="badge text-bg-warning">{{ __(':n kanıt', ['n' => $c->review_count]) }}</span>@endif</td>
            <td><a href="{{ route('advertiser.campaigns.show', $c) }}" class="btn btn-sm btn-light">{{ __('Detay') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty-state"><i class="bi bi-megaphone"></i>{{ __('Henüz kampanyan yok.') }} <a href="{{ route('advertiser.campaigns.create') }}">{{ __('İlk kampanyanı oluştur') }}</a></td></tr>
    @endforelse
</table></div>
