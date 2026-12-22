<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Campaign;
use App\Models\Platform;
use App\Models\TaskClaim;
use App\Models\TaskType;
use App\Services\CampaignService;
use App\Services\TaskService;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $campaigns = $user->campaigns();
        $stats = [
            'active' => (clone $campaigns)->where('status', 'active')->count(),
            'pending_review' => TaskClaim::whereIn('campaign_id', (clone $campaigns)->select('id'))->where('status', 'submitted')->count(),
            'completed' => (int) (clone $campaigns)->sum('completed_count'),
            'spent' => (float) (clone $campaigns)->sum('budget_spent'),
        ];
        $recent = $user->campaigns()->with('taskType.platform')->latest()->limit(5)->get();
        $announcements = Announcement::where('is_active', true)->whereIn('audience', ['all', 'advertiser'])->latest()->limit(3)->get();

        return view('advertiser.dashboard', compact('user', 'stats', 'recent', 'announcements'));
    }

    public function index(Request $request)
    {
        $campaigns = $request->user()->campaigns()->with('taskType.platform')
            ->withCount(['claims as review_count' => fn ($q) => $q->where('status', 'submitted')])
            ->latest()->paginate(20);

        return view('advertiser.campaigns', compact('campaigns'));
    }

    public function create()
    {
        $platforms = Platform::where('is_active', true)->with(['taskTypes' => fn ($q) => $q->where('is_active', true)])->orderBy('sort')->get();

        return view('advertiser.create', [
            'platforms' => $platforms,
            'commission' => (float) setting('commission_percent', 30),
            'minQty' => (int) setting('min_campaign_quantity', 10),
        ]);
    }

    public function store(Request $request, CampaignService $service)
    {
        $data = $request->validate([
            'task_type_id' => ['required', 'exists:task_types,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'target_url' => ['required', 'url', 'max:500'],
            'quantity' => ['required', 'integer', 'min:'.(int) setting('min_campaign_quantity', 10), 'max:100000'],
            'unit_price' => ['required', 'numeric', 'min:0.01', 'max:10000'],
            'daily_limit' => ['nullable', 'integer', 'min:1'],
            'gender' => ['nullable', 'in:any,male,female'],
            'city' => ['nullable', 'string', 'max:64'],
            'min_approved_tasks' => ['nullable', 'integer', 'min:0'],
            'comment_pool' => ['nullable', 'string', 'max:20000'],
        ]);
        $data['requires_account'] = setting('feature_social_accounts') === '1' && $request->boolean('requires_account');
        $type = TaskType::where('is_active', true)->findOrFail($data['task_type_id']);
        try {
            $campaign = $service->create($request->user(), $type, $data);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('advertiser.campaigns.show', $campaign)->with('success',
            $campaign->status === 'active' ? __('Kampanya yayında.') : __('Kampanya oluşturuldu, yönetici onayından sonra yayına girecek.'));
    }

    public function show(Request $request, Campaign $campaign)
    {
        abort_unless($campaign->user_id === $request->user()->id, 403);
        $status = $request->query('status', 'submitted');
        $claims = $campaign->claims()->with('user')->where('status', $status)->latest('submitted_at')->paginate(30)->withQueryString();

        return view('advertiser.show', compact('campaign', 'claims', 'status'));
    }

    public function toggle(Request $request, Campaign $campaign)
    {
        abort_unless($campaign->user_id === $request->user()->id, 403);
        if ($campaign->status === 'active') {
            $campaign->update(['status' => 'paused']);
        } elseif ($campaign->status === 'paused') {
            $campaign->update(['status' => 'active']);
        }

        return back();
    }

    public function cancel(Request $request, Campaign $campaign, CampaignService $service)
    {
        abort_unless($campaign->user_id === $request->user()->id, 403);
        try {
            $refund = $service->close($campaign);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':a reklam bakiyene iade edildi.', ['a' => money($refund)]));
    }

    public function review(Request $request, TaskClaim $claim, TaskService $tasks)
    {
        abort_unless($claim->campaign->user_id === $request->user()->id, 403);
        abort_unless(setting('advertiser_review') === '1', 403);
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
        ]);
        $data['action'] === 'approve'
            ? $tasks->approve($claim, $request->user())
            : $tasks->reject($claim, $data['reason'], $request->user());

        return back()->with('success', __('İşlem kaydedildi.'));
    }

    public function bulkApprove(Request $request, Campaign $campaign, TaskService $tasks)
    {
        abort_unless($campaign->user_id === $request->user()->id && setting('advertiser_review') === '1', 403);
        $ids = array_map('intval', (array) $request->input('ids', []));
        $campaign->claims()->whereIn('id', $ids)->where('status', 'submitted')->get()
            ->each(fn ($c) => $tasks->approve($c, $request->user()));

        return back()->with('success', __('Seçilen kanıtlar onaylandı.'));
    }
}
