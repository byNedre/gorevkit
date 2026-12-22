<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\BossEvent;
use App\Models\BossHit;
use App\Models\Castle;
use App\Models\CastleResult;
use App\Models\LotteryDraw;
use App\Models\LotteryTicket;
use App\Models\Platform;
use App\Models\SocialAccount;
use App\Models\TownItem;
use App\Models\User;
use App\Models\WheelSegment;
use App\Models\WheelSpin;
use App\Services\CommunityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    public function __construct(protected CommunityService $community) {}

    // ---------- canlı akış (herkese açık) ----------

    public function feed()
    {
        return response()->json(['items' => array_map(fn ($r) => [
            'user' => $r['user'], 'text' => $r['text'], 'amount' => money($r['amount']), 'ago' => $r['ago'],
        ], $this->community->liveFeed())]);
    }

    // ---------- rozetler ----------

    public function badges(Request $request)
    {
        $u = $request->user();
        $this->community->checkBadges($u);
        $mine = DB::table('user_badges')->where('user_id', $u->id)->pluck('created_at', 'badge_id');
        $badges = Badge::where('is_active', true)->orderBy('metric')->orderBy('threshold')->get();
        $progress = [];
        foreach ($badges->pluck('metric')->unique() as $m) {
            $progress[$m] = $this->community->badgeMetric($u, $m);
        }

        return view('worker.badges', ['badges' => $badges, 'mine' => $mine, 'progress' => $progress, 'labels' => Badge::metricLabels(), 'u' => $u]);
    }

    // ---------- sosyal hesaplar ----------

    public function addSocial(Request $request)
    {
        $data = $request->validate([
            'platform_id' => ['required', Rule::exists('platforms', 'id')->where('is_active', true)],
            'handle' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $handle = SocialAccount::normalize($data['handle']);
        if ($handle === '' || ! preg_match('/^[\p{L}0-9._\-]+$/u', $handle)) {
            return back()->with('error', __('Geçerli bir kullanıcı adı yaz (ör. kullaniciadi).'));
        }
        $taken = SocialAccount::where('platform_id', $data['platform_id'])->where('handle', $handle)->where('user_id', '!=', $request->user()->id)->exists();
        if ($taken) {
            return back()->with('error', __('Bu hesap başka bir üyeye kayıtlı. Sana aitse destek bileti aç.'));
        }
        SocialAccount::updateOrCreate(['user_id' => $request->user()->id, 'platform_id' => $data['platform_id']], ['handle' => $handle]);

        return redirect(route('profile').'#social')->with('success', __('Sosyal hesap kaydedildi.'));
    }

    public function removeSocial(Request $request, SocialAccount $account)
    {
        abort_unless($account->user_id === $request->user()->id, 403);
        $account->delete();

        return redirect(route('profile').'#social')->with('success', __('Hesap kaldırıldı.'));
    }

    // ---------- çark ve çekiliş ----------

    public function wheel(Request $request)
    {
        $u = $request->user();
        $draw = CommunityService::on('lottery') ? $this->community->currentDraw() : null;

        return view('worker.wheel', [
            'u' => $u,
            'segments' => WheelSegment::where('is_active', true)->orderBy('id')->get(),
            'perKey' => (int) setting('wheel_tasks_per_key', 5),
            'spins' => WheelSpin::where('user_id', $u->id)->latest('id')->limit(10)->get(),
            'draw' => $draw,
            'myTickets' => $draw ? (int) LotteryTicket::where('lottery_draw_id', $draw->id)->where('user_id', $u->id)->value('count') : 0,
            'pastDraws' => LotteryDraw::with('winner')->where('status', 'drawn')->latest('draw_at')->limit(5)->get(),
        ]);
    }

    public function spin(Request $request)
    {
        try {
            $spin = $this->community->spin($request->user());
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
        $segments = WheelSegment::where('is_active', true)->orderBy('id')->pluck('id')->values();

        return response()->json([
            'index' => $segments->search($spin->wheel_segment_id),
            'label' => optional($spin->segment ?? WheelSegment::find($spin->wheel_segment_id))->label,
            'type' => $spin->type,
            'keys' => $request->user()->fresh()->wheel_keys,
        ]);
    }

    // ---------- kasaba ----------

    public function town(Request $request)
    {
        $u = $request->user();
        $week = now()->startOfWeek();

        return view('worker.town', [
            'u' => $u,
            'castles' => Castle::withCount('members')->get(),
            'scores' => $this->community->castleScores($week),
            'lastResult' => CastleResult::with('castle')->latest('period')->first(),
            'items' => TownItem::where('is_active', true)->orderBy('price')->get(),
            'owned' => DB::table('user_items')->where('user_id', $u->id)->pluck('town_item_id')->all(),
            'boss' => BossEvent::current() ?? BossEvent::where('status', '!=', 'active')->latest('ends_at')->first(),
            'myHit' => ($b = BossEvent::current()) ? (int) BossHit::where('boss_event_id', $b->id)->where('user_id', $u->id)->value('damage') : 0,
            'topHits' => ($b = BossEvent::current()) ? BossHit::with('user')->where('boss_event_id', $b->id)->orderByDesc('damage')->limit(5)->get() : collect(),
            'avatars' => ['🧑', '👩', '🧔', '👱', '🧕', '👨‍🦱', '🥷', '🧙', '🧝', '🦸', '🤠', '😎'],
            'changeDays' => (int) setting('castle_change_days', 7),
        ]);
    }

    public function avatar(Request $request)
    {
        $data = $request->validate(['avatar' => ['required', 'string', 'max:16', Rule::in(['🧑', '👩', '🧔', '👱', '🧕', '👨‍🦱', '🥷', '🧙', '🧝', '🦸', '🤠', '😎'])]]);
        $request->user()->update(['avatar' => $data['avatar']]);

        return back()->with('success', __('Karakterin güncellendi.'));
    }

    public function castle(Request $request)
    {
        $data = $request->validate(['castle_id' => ['required', 'exists:castles,id']]);
        $u = $request->user();
        $days = (int) setting('castle_change_days', 7);
        if ($u->castle_id && $u->castle_changed_at && $u->castle_changed_at->gt(now()->subDays($days))) {
            return back()->with('error', __('Şatonu :d gün içinde yalnızca bir kez değiştirebilirsin.', ['d' => $days]));
        }
        $u->forceFill(['castle_id' => $data['castle_id'], 'castle_changed_at' => now()])->save();

        return back()->with('success', __('Şatona katıldın.'));
    }

    public function buy(Request $request, TownItem $item)
    {
        abort_unless($item->is_active, 404);
        $u = $request->user();
        if ($u->level() < $item->min_level) {
            return back()->with('error', __('Bunun için :l. seviye olmalısın.', ['l' => $item->min_level]));
        }
        try {
            DB::transaction(function () use ($u, $item) {
                $locked = User::whereKey($u->id)->lockForUpdate()->first();
                if (DB::table('user_items')->where('user_id', $u->id)->where('town_item_id', $item->id)->exists()) {
                    throw new \RuntimeException(__('Bu zaten sende var.'));
                }
                if ($locked->town_coins < $item->price) {
                    throw new \RuntimeException(__('Yeterli altının yok.'));
                }
                $locked->decrement('town_coins', $item->price);
                DB::table('user_items')->insert(['user_id' => $u->id, 'town_item_id' => $item->id, 'created_at' => now()]);
                $locked->forceFill(['pet_item_id' => $item->id])->save();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':i artık senin!', ['i' => $item->name]));
    }

    public function equip(Request $request, TownItem $item)
    {
        $u = $request->user();
        abort_unless(DB::table('user_items')->where('user_id', $u->id)->where('town_item_id', $item->id)->exists(), 403);
        $u->forceFill(['pet_item_id' => $u->pet_item_id === $item->id ? null : $item->id])->save();

        return back();
    }
}
