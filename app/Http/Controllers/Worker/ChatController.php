<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ekipler ve site içi sohbet. Paylaşımlı hostingde WebSocket olmadığı için birkaç saniyede bir yoklama (polling) yapılır.
 */
class ChatController extends Controller
{
    protected function rooms(Request $request)
    {
        $u = $request->user();
        $joined = DB::table('chat_room_members')->where('user_id', $u->id)->pluck('chat_room_id')->all();

        return ChatRoom::with('platform')->where('is_active', true)->withCount('members')->orderBy('sort')->get()
            ->map(function ($r) use ($joined, $u) {
                $r->joined = $r->kind === 'main' || in_array($r->id, $joined);
                $r->locked = $u->level() < $r->min_level;

                return $r;
            });
    }

    public function index(Request $request, ?ChatRoom $room = null)
    {
        $rooms = $this->rooms($request);
        $room ??= $rooms->firstWhere('kind', 'main') ?? $rooms->first();
        abort_unless($room && $room->is_active, 404);
        $member = $room->isMember($request->user());

        return view('worker.chat', [
            'rooms' => $rooms,
            'room' => $room,
            'member' => $member,
            'canPost' => $this->postBlockReason($request) === null,
            'blockReason' => $this->postBlockReason($request),
        ]);
    }

    protected function postBlockReason(Request $request): ?string
    {
        $u = $request->user();
        if ($u->chat_muted_until && $u->chat_muted_until->isFuture()) {
            return __('Sohbetten :t tarihine kadar uzaklaştırıldın.', ['t' => $u->chat_muted_until->format('d.m.Y H:i')]);
        }
        if ($u->approved_tasks < (int) setting('chat_min_approved', 1) && ! $u->isAdmin()) {
            return __('Mesaj yazabilmek için en az :n onaylı görevin olmalı.', ['n' => (int) setting('chat_min_approved', 1)]);
        }

        return null;
    }

    public function messages(Request $request, ChatRoom $room)
    {
        abort_unless($room->is_active && $room->isMember($request->user()), 403);
        $after = (int) $request->query('after', 0);
        $q = ChatMessage::with('user:id,username,role,avatar,pet_item_id,crown_until')->where('chat_room_id', $room->id)->where('is_deleted', false);
        $msgs = $after > 0
            ? $q->where('id', '>', $after)->orderBy('id')->limit(100)->get()
            : $q->latest('id')->limit(50)->get()->reverse()->values();
        if ($msgs->isNotEmpty() && $room->kind !== 'main') {
            DB::table('chat_room_members')->where('chat_room_id', $room->id)->where('user_id', $request->user()->id)->update(['last_read_id' => $msgs->last()->id]);
        }
        $me = $request->user();

        return response()->json(['messages' => $msgs->map(fn ($m) => [
            'id' => $m->id,
            'user' => $m->user?->displayName() ?? '?',
            'admin' => $m->user?->isAdmin() ?? false,
            'mine' => $m->user_id === $me->id,
            'body' => $m->body,
            'time' => $m->created_at?->format('H:i'),
        ])]);
    }

    public function send(Request $request, ChatRoom $room)
    {
        $u = $request->user();
        abort_unless($room->is_active && $room->isMember($u), 403);
        if ($reason = $this->postBlockReason($request)) {
            return response()->json(['error' => $reason], 422);
        }
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);
        $body = trim(preg_replace('/\s+/u', ' ', $data['body']));
        if ($body === '') {
            return response()->json(['error' => __('Mesaj boş olamaz.')], 422);
        }
        if (! $room->allow_links && ! $u->isAdmin() && preg_match('#(https?://|www\.|\b[a-z0-9-]+\.(com|net|org|xyz|me|io|tr|link|ly)\b)#i', $body)) {
            return response()->json(['error' => __('Bu odada bağlantı paylaşılamaz.')], 422);
        }
        $slow = max(0, (int) setting('chat_slow_seconds', 5));
        if ($slow > 0 && ! $u->isAdmin() && ! Cache::add('chat_slow_'.$u->id, 1, $slow)) {
            return response()->json(['error' => __('Biraz yavaş: :s saniyede bir mesaj yazabilirsin.', ['s' => $slow])], 429);
        }
        $m = ChatMessage::create(['chat_room_id' => $room->id, 'user_id' => $u->id, 'body' => $body, 'created_at' => now()]);

        return response()->json(['id' => $m->id]);
    }

    public function join(Request $request, ChatRoom $room)
    {
        $u = $request->user();
        if (! $room->canJoin($u)) {
            return back()->with('error', __('Bu ekibe katılmak için :l. seviye olmalısın.', ['l' => $room->min_level]));
        }
        $room->members()->syncWithoutDetaching([$u->id]);

        return redirect()->route('chat', $room)->with('success', __('Ekibe katıldın.'));
    }

    public function leave(Request $request, ChatRoom $room)
    {
        $room->members()->detach($request->user()->id);

        return redirect()->route('chat')->with('success', __('Ekipten ayrıldın.'));
    }
}
