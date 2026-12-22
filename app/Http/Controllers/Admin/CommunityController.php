<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Badge;
use App\Models\BossEvent;
use App\Models\Castle;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\LotteryDraw;
use App\Models\Platform;
use App\Models\SocialAccount;
use App\Models\TownItem;
use App\Models\User;
use App\Models\WheelSegment;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Topluluk ve oyun modüllerinin yönetimi: aç/kapa, ayarlar ve içerik. */
class CommunityController extends Controller
{
    public const FEATURES = ['chat', 'live_feed', 'badges', 'crown', 'social_accounts', 'wheel', 'lottery', 'town', 'pwa'];

    public const TABS = ['general', 'chat', 'badges', 'wheel', 'town'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS) ? $request->query('tab') : 'general';

        return view('admin.community', [
            'tab' => $tab,
            's' => Settings::all(),
            'rooms' => ChatRoom::with('platform')->withCount('members')->orderBy('sort')->get(),
            'messages' => $tab === 'chat' ? ChatMessage::with(['user', 'room'])->where('is_deleted', false)->latest('id')->limit(100)->get() : collect(),
            'platforms' => Platform::orderBy('sort')->get(),
            'badges' => Badge::orderBy('metric')->orderBy('threshold')->get(),
            'segments' => WheelSegment::orderBy('id')->get(),
            'draws' => LotteryDraw::with('winner')->latest('draw_at')->limit(10)->get(),
            'castles' => Castle::withCount('members')->get(),
            'items' => TownItem::orderBy('price')->get(),
            'bosses' => BossEvent::latest('id')->limit(10)->get(),
            'socialCount' => SocialAccount::count(),
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'chat_min_approved' => ['required', 'integer', 'min:0'],
            'chat_slow_seconds' => ['required', 'integer', 'min:0', 'max:600'],
            'onboarding_social_count' => ['required', 'integer', 'min:0', 'max:10'],
            'referral_bonus_tasks' => ['required', 'integer', 'min:1'],
            'referral_bonus_referrer' => ['required', 'numeric', 'min:0'],
            'referral_bonus_referee' => ['required', 'numeric', 'min:0'],
            'wheel_tasks_per_key' => ['required', 'integer', 'min:1', 'max:1000'],
            'lottery_prize' => ['required', 'numeric', 'min:0'],
            'lottery_day' => ['required', 'integer', 'min:0', 'max:6'],
            'lottery_hour' => ['required', 'integer', 'min:0', 'max:23'],
            'town_coins_task' => ['required', 'integer', 'min:0'],
            'town_coins_offer' => ['required', 'integer', 'min:0'],
            'castle_race_reward' => ['required', 'numeric', 'min:0'],
            'castle_change_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);
        foreach (self::FEATURES as $f) {
            $data['feature_'.$f] = $request->boolean('feature_'.$f) ? '1' : '0';
        }
        $data['referral_bonus_enabled'] = $request->boolean('referral_bonus_enabled') ? '1' : '0';
        Settings::set($data);
        AuditLog::record('community.settings', null, array_keys($data));

        return back()->with('success', __('Ayarlar kaydedildi.'));
    }

    // ---------- sohbet ----------

    public function saveRoom(Request $request, ?ChatRoom $room = null)
    {
        if ($request->boolean('delete') && $room?->exists && $room->kind !== 'main') {
            $room->delete();

            return back()->with('success', __('Silindi.'));
        }
        $data = $request->validate([
            'name_tr' => ['required', 'string', 'max:80'],
            'name_en' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'kind' => ['required', Rule::in(['platform', 'team', 'main'])],
            'platform_id' => ['nullable', 'exists:platforms,id'],
            'min_level' => ['required', 'integer', 'min:1', 'max:1000'],
            'sort' => ['nullable', 'integer'],
        ]);
        if ($data['kind'] === 'main' && ChatRoom::where('kind', 'main')->when($room?->exists, fn ($q) => $q->whereKeyNot($room->id))->exists()) {
            return back()->with('error', __('Yalnızca bir ana sohbet olabilir.'));
        }
        $data['allow_links'] = $request->boolean('allow_links');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        $room && $room->exists ? $room->update($data) : ChatRoom::create($data);

        return back()->with('success', __('Kaydedildi.'));
    }

    public function deleteMessage(ChatMessage $message)
    {
        $message->update(['is_deleted' => true]);
        AuditLog::record('chat.delete', $message->user, ['message' => $message->id]);

        return back()->with('success', __('Mesaj silindi.'));
    }

    public function mute(Request $request, User $user)
    {
        $hours = (int) $request->validate(['hours' => ['required', 'integer', 'min:0', 'max:8760']])['hours'];
        $user->forceFill(['chat_muted_until' => $hours > 0 ? now()->addHours($hours) : null])->save();
        if ($hours > 0 && $request->boolean('purge')) {
            ChatMessage::where('user_id', $user->id)->update(['is_deleted' => true]);
        }
        AuditLog::record('chat.mute', $user, ['hours' => $hours]);

        return back()->with('success', $hours > 0 ? __(':u sohbetten :h saat uzaklaştırıldı.', ['u' => $user->username, 'h' => $hours]) : __('Uzaklaştırma kaldırıldı.'));
    }

    // ---------- rozetler ----------

    public function saveBadge(Request $request, ?Badge $badge = null)
    {
        if ($request->boolean('delete') && $badge?->exists) {
            $badge->delete();

            return back()->with('success', __('Silindi.'));
        }
        $data = $request->validate([
            'name_tr' => ['required', 'string', 'max:60'],
            'name_en' => ['nullable', 'string', 'max:60'],
            'icon' => ['required', 'regex:/^bi-[a-z0-9-]+$/'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'metric' => ['required', Rule::in(Badge::METRICS)],
            'threshold' => ['required', 'integer', 'min:1'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $badge && $badge->exists ? $badge->update($data) : Badge::create($data);

        return back()->with('success', __('Kaydedildi.'));
    }

    // ---------- çark ----------

    public function saveSegment(Request $request, ?WheelSegment $segment = null)
    {
        if ($request->boolean('delete') && $segment?->exists) {
            $segment->delete();

            return back()->with('success', __('Silindi.'));
        }
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'type' => ['required', Rule::in(WheelSegment::TYPES)],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'weight' => ['required', 'integer', 'min:0', 'max:100000'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $segment && $segment->exists ? $segment->update($data) : WheelSegment::create($data);

        return back()->with('success', __('Kaydedildi.'));
    }

    // ---------- kasaba ----------

    public function saveCastle(Request $request, Castle $castle)
    {
        $castle->update($request->validate([
            'name_tr' => ['required', 'string', 'max:40'],
            'name_en' => ['nullable', 'string', 'max:40'],
            'emoji' => ['required', 'string', 'max:16'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]));

        return back()->with('success', __('Kaydedildi.'));
    }

    public function saveItem(Request $request, ?TownItem $item = null)
    {
        if ($request->boolean('delete') && $item?->exists) {
            $item->delete();

            return back()->with('success', __('Silindi.'));
        }
        $data = $request->validate([
            'name_tr' => ['required', 'string', 'max:40'],
            'name_en' => ['nullable', 'string', 'max:40'],
            'emoji' => ['required', 'string', 'max:16'],
            'price' => ['required', 'integer', 'min:0'],
            'min_level' => ['required', 'integer', 'min:1'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['kind'] = 'pet';
        $item && $item->exists ? $item->update($data) : TownItem::create($data);

        return back()->with('success', __('Kaydedildi.'));
    }

    public function saveBoss(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'emoji' => ['required', 'string', 'max:16'],
            'hp' => ['required', 'integer', 'min:10'],
            'prize_pool' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);
        BossEvent::create($data);
        AuditLog::record('boss.create', null, $data);

        return back()->with('success', __('Boss etkinliği oluşturuldu.'));
    }

    public function cancelBoss(BossEvent $boss)
    {
        if ($boss->status === 'active') {
            $boss->update(['status' => 'lost', 'ends_at' => now()]);
        }

        return back()->with('success', __('Etkinlik bitirildi.'));
    }
}
