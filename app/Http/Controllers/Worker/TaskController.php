<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\OfferwallNetwork;
use App\Models\Platform;
use App\Models\TaskClaim;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function __construct(protected TaskService $tasks) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $platforms = Platform::where('is_active', true)->orderBy('sort')->get();
        $q = Campaign::availableFor($user)->with('taskType.platform');
        if ($request->filled('platform')) {
            $q->whereHas('taskType', fn ($t) => $t->where('platform_id', $request->integer('platform')));
        }
        $sort = $request->query('sort', 'reward');
        $sort === 'new' ? $q->latest() : $q->orderByDesc('worker_reward');
        $campaigns = $q->paginate(24)->withQueryString();
        $offerwalls = $campaigns->isEmpty() ? OfferwallNetwork::where('is_active', true)->orderBy('sort')->get() : collect();

        return view('worker.tasks', compact('platforms', 'campaigns', 'offerwalls'));
    }

    public function claim(Request $request, Campaign $campaign)
    {
        try {
            $claim = $this->tasks->claim($request->user(), $campaign);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('my-tasks.show', $claim);
    }

    public function hide(Request $request, Campaign $campaign)
    {
        DB::table('hidden_campaigns')->insertOrIgnore(['user_id' => $request->user()->id, 'campaign_id' => $campaign->id]);

        return back()->with('success', __('Görev gizlendi.'));
    }

    public function mine(Request $request)
    {
        $status = $request->query('status');
        $claims = TaskClaim::where('user_id', $request->user()->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with('campaign.taskType.platform')->latest('updated_at')->paginate(20)->withQueryString();

        return view('worker.my-tasks', compact('claims', 'status'));
    }

    public function show(Request $request, TaskClaim $claim)
    {
        abort_unless($claim->user_id === $request->user()->id, 403);
        if ($claim->status === 'reserved' && $claim->expires_at?->isPast()) {
            $this->tasks->expire($claim);
            $claim->refresh();
        }
        $claim->load('campaign.taskType.platform');

        $autoVerify = $claim->status === 'reserved' && app(\App\Services\AutoVerifyService::class)->supports($claim->campaign);

        return view('worker.task-show', compact('claim', 'autoVerify'));
    }

    public function submit(Request $request, TaskClaim $claim)
    {
        abort_unless($claim->user_id === $request->user()->id, 403);
        $type = $claim->campaign->taskType;
        $data = $request->validate([
            'proof_text' => [$type->requires_text ? 'required' : 'nullable', 'string', 'max:1000'],
            'proof_image' => [$type->requires_image ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        try {
            $this->tasks->submit($claim, $data['proof_text'] ?? null, $request->file('proof_image'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('tasks.index')->with('success', __('Kanıtın gönderildi. Onaylanınca kazancın bakiyene eklenecek.'));
    }

    public function cancel(Request $request, TaskClaim $claim)
    {
        abort_unless($claim->user_id === $request->user()->id, 403);
        $this->tasks->cancel($claim);

        return redirect()->route('tasks.index')->with('success', __('Görev bırakıldı.'));
    }

    public function offerwalls(Request $request)
    {
        $networks = OfferwallNetwork::where('is_active', true)->orderBy('sort')->get();
        $current = $request->filled('n') ? $networks->firstWhere('slug', $request->query('n')) : $networks->first();
        $recent = $request->user()->ledger()->whereIn('type', ['offerwall', 'chargeback'])->latest('id')->limit(10)->get();

        return view('worker.offerwalls', compact('networks', 'current', 'recent'));
    }
}
