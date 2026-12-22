<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\TaskClaim;
use App\Services\CampaignService;
use App\Services\TaskService;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $campaigns = Campaign::with(['user', 'taskType.platform'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.campaigns.index', compact('campaigns', 'status'));
    }

    public function action(Request $request, Campaign $campaign, CampaignService $service)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,pause,resume,cancel'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            match ($data['action']) {
                'approve' => $campaign->status === 'pending' ? tap($campaign->update(['status' => 'active']), fn () => CampaignService::announce($campaign)) : null,
                'pause' => $campaign->update(['status' => 'paused']),
                'resume' => $campaign->update(['status' => 'active']),
                'reject' => $service->close($campaign, 'rejected', $data['reason'] ?? null),
                'cancel' => $service->close($campaign, 'cancelled', $data['reason'] ?? null),
            };
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLog::record('campaign.'.$data['action'], $campaign, $data);

        return back()->with('success', __('İşlem kaydedildi.'));
    }

    public function claims(Request $request)
    {
        $status = $request->query('status', 'submitted');
        $claims = TaskClaim::with(['user', 'campaign.taskType.platform', 'campaign.user'])
            ->where('status', $status)->oldest('submitted_at')->paginate(40)->withQueryString();

        return view('admin.claims', compact('claims', 'status'));
    }

    public function review(Request $request, TaskService $tasks)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:approve,reject'],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
        ]);
        $claims = TaskClaim::whereIn('id', $data['ids'])->where('status', 'submitted')->get();
        foreach ($claims as $c) {
            $data['action'] === 'approve' ? $tasks->approve($c, $request->user()) : $tasks->reject($c, $data['reason'], $request->user());
        }
        AuditLog::record('claims.'.$data['action'], null, ['ids' => $claims->pluck('id')->all(), 'reason' => $data['reason'] ?? null]);

        return back()->with('success', __(':n kanıt işlendi.', ['n' => $claims->count()]));
    }
}
