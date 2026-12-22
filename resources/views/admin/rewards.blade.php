@extends('layouts.app')
@section('title', __('Ödüller ve Seri'))
@section('content')
@php $metrics = ['tasks_submitted' => __('Gönderilen görev sayısı'), 'tasks_approved' => __('Onaylanan görev sayısı'), 'offerwall_count' => __('Tamamlanan anket/teklif sayısı'), 'surveys_count' => __('Tamamlanan anket sayısı'), 'offers_count' => __('Tamamlanan oyun/uygulama teklifi'), 'earned_amount' => __('Kazanılan tutar')]; @endphp
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card p-3"><div class="small text-muted">{{ __('Bugün dağıtılan bonus') }}</div><div class="fs-5 fw-bold">{{ money($stats['today']) }}</div></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="small text-muted">{{ __('Bu ay dağıtılan bonus') }}</div><div class="fs-5 fw-bold">{{ money($stats['month']) }}</div></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="small text-muted">{{ __('Bugün seri ödülü alan') }}</div><div class="fs-5 fw-bold">{{ $stats['checkins_today'] }}</div></div></div>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <form method="post" action="{{ route('admin.rewards.settings') }}" class="card p-4">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Günlük seri') }}</h2>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="checkin_enabled" value="1" @checked($s['checkin_enabled'] === '1') id="ce"><label for="ce" class="form-check-label">{{ __('Açık') }}</label></div>
            <div class="form-check form-switch mb-2"><input type="checkbox" class="form-check-input" name="checkin_requires_task" value="1" @checked($s['checkin_requires_task'] === '1') id="crt"><label for="crt" class="form-check-label">{{ __('Ödül için o gün en az 1 görev/anket gerekli') }}</label></div>
            <label class="form-label small">{{ __('Gün gün ödüller (virgülle, döngü)') }}</label><input name="checkin_rewards" value="{{ $s['checkin_rewards'] }}" class="form-control mb-2">
            <div class="row g-2 mb-3">
                <div class="col-6"><label class="form-label small">{{ __('30. gün bonusu') }}</label><input name="checkin_day30_bonus" value="{{ $s['checkin_day30_bonus'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Aylık seri koruma hakkı') }}</label><input name="monthly_shields" value="{{ $s['monthly_shields'] }}" class="form-control"></div>
            </div>
            <h2 class="h6 fw-bold">{{ __('Hedefler, seviye ve rehber') }}</h2>
            <div class="row g-2 mb-3">
                <div class="col-6"><label class="form-label small">{{ __('Günlük sandık ödülü') }}</label><input name="goals_chest_reward" value="{{ $s['goals_chest_reward'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Başlangıç rehberi ödülü') }}</label><input name="onboarding_reward" value="{{ $s['onboarding_reward'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('Seviye başı offerwall bonusu %') }}</label><input name="level_offer_bonus_step" value="{{ $s['level_offer_bonus_step'] }}" class="form-control"></div>
                <div class="col-6"><label class="form-label small">{{ __('En fazla seviye bonusu %') }}</label><input name="level_offer_bonus_max" value="{{ $s['level_offer_bonus_max'] }}" class="form-control"></div>
            </div>
            <h2 class="h6 fw-bold">{{ __('Haftalık liderlik') }}</h2>
            <div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="leaderboard_enabled" value="1" @checked($s['leaderboard_enabled'] === '1') id="le"><label for="le" class="form-check-label">{{ __('Açık') }}</label></div>
            <label class="form-label small">{{ __('Sıra ödülleri (virgülle: 1., 2., 3. ...)') }}</label><input name="leaderboard_prizes" value="{{ $s['leaderboard_prizes'] }}" class="form-control mb-3">
            <button class="btn btn-brand">{{ __('Kaydet') }}</button>
            <div class="form-text">{{ __('Tüm bonuslar sitenin kasasından ödenir. Aylık bonus toplamını yukarıdan takip edin.') }}</div>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="card mb-4"><div class="card-header bg-white fw-semibold">{{ __('Günlük hedefler') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                <thead><tr><th>{{ __('Başlık (TR / EN)') }}</th><th>{{ __('Ölçüt') }}</th><th>{{ __('Hedef') }}</th><th>{{ __('Ödül') }}</th><th></th></tr></thead>
                @foreach ($goals->push(new \App\Models\DailyGoal(['is_active' => true, 'metric' => 'tasks_submitted', 'target' => 1, 'reward' => 0.1])) as $g)
                    <tr><form method="post" action="{{ route('admin.rewards.goal', $g->exists ? $g : null) }}">@csrf
                        <td><input name="title_tr" value="{{ $g->title_tr }}" class="form-control form-control-sm mb-1" placeholder="{{ __('Yeni hedef') }}" required><input name="title_en" value="{{ $g->title_en }}" class="form-control form-control-sm" placeholder="EN"></td>
                        <td><select name="metric" class="form-select form-select-sm">@foreach ($metrics as $k => $l)<option value="{{ $k }}" @selected($g->metric === $k)>{{ $l }}</option>@endforeach</select></td>
                        <td><input name="target" value="{{ $g->target }}" class="form-control form-control-sm" style="width:70px"></td>
                        <td><input name="reward" value="{{ $g->reward }}" class="form-control form-control-sm mb-1" style="width:80px">
                            <select name="reward_type" class="form-select form-select-sm" style="width:110px"><option value="money">{{ __('Para') }}</option><option value="key" @selected($g->reward_type === 'key')>{{ __('Anahtar (adet)') }}</option><option value="ticket" @selected($g->reward_type === 'ticket')>{{ __('Altın Bilet (adet)') }}</option></select></td>
                        <td class="text-nowrap"><label><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($g->is_active)> {{ __('Aktif') }}</label>
                            @if ($g->exists)<br><label class="text-danger"><input type="checkbox" class="form-check-input" name="delete" value="1"> {{ __('Sil') }}</label>@endif
                            <br><button class="btn btn-sm {{ $g->exists ? 'btn-light' : 'btn-brand' }} mt-1">{{ $g->exists ? __('Kaydet') : __('Ekle') }}</button></td>
                    </form></tr>
                @endforeach
            </table></div></div>
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Dağıtılan liderlik ödülleri') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($payouts as $p)
                    <tr><td>{{ $p->period }}</td><td>{{ $p->rank }}.</td><td>{{ $p->user?->username }}</td><td>{{ $p->score }} {{ __('puan') }}</td><td class="text-success">{{ money($p->amount) }}</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Henüz ödül dağıtılmadı.') }}</td></tr>
                @endforelse
            </table></div></div>
    </div>
</div>
@endsection
