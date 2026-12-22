<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Deposit;
use App\Models\LedgerEntry;
use App\Models\Withdrawal;
use App\Services\WalletService;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function withdrawals(Request $request)
    {
        $status = $request->query('status', 'pending');
        $withdrawals = Withdrawal::with('user')->where('method', '!=', 'ad_balance')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->oldest()->paginate(30)->withQueryString();

        return view('admin.withdrawals', compact('withdrawals', 'status'));
    }

    public function withdrawalAction(Request $request, Withdrawal $withdrawal, WithdrawalService $service)
    {
        $data = $request->validate([
            'action' => ['required', 'in:pay,reject'],
            'note' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $data['action'] === 'pay'
                ? $service->markPaid($withdrawal, $request->user(), $data['note'] ?? null, $data['code'] ?? null)
                : $service->reject($withdrawal, $request->user(), $data['note']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLog::record('withdrawal.'.$data['action'], $withdrawal, ['note' => $data['note'] ?? null]);

        return back()->with('success', __('İşlem kaydedildi.'));
    }

    public function deposits(Request $request)
    {
        $status = $request->query('status', 'pending');
        $deposits = Deposit::with('user')->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->oldest()->paginate(30)->withQueryString();

        return view('admin.deposits', compact('deposits', 'status'));
    }

    public function depositAction(Request $request, Deposit $deposit, WalletService $wallet)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $done = DB::transaction(function () use ($deposit, $data, $wallet, $request) {
            $d = Deposit::whereKey($deposit->id)->lockForUpdate()->first();
            if ($d->status !== 'pending') {
                return false;
            }
            if ($data['action'] === 'approve') {
                $amount = isset($data['amount']) ? (float) $data['amount'] : (float) $d->amount;
                $d->update(['status' => 'approved', 'amount' => $amount, 'admin_note' => $data['note'] ?? null,
                    'processed_by' => $request->user()->id, 'processed_at' => now()]);
                $wallet->credit($d->user, WalletService::AD, $amount, 'deposit', __('Bakiye yükleme #:id', ['id' => $d->id]), $d, $request->user()->id);
                $d->user->notify(new \App\Notifications\SiteNotification('Bakiyene :amount yüklendi.', ['amount' => $amount], route('advertiser.balance'), 'bi-credit-card'));
            } else {
                $d->update(['status' => 'rejected', 'admin_note' => $data['note'] ?? null,
                    'processed_by' => $request->user()->id, 'processed_at' => now()]);
            }

            return true;
        });
        if (! $done) {
            return back()->with('error', __('Talep zaten işlenmiş.'));
        }
        AuditLog::record('deposit.'.$data['action'], $deposit, $data);

        return back()->with('success', __('İşlem kaydedildi.'));
    }

    public function ledger(Request $request)
    {
        $entries = LedgerEntry::with('user')
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('user'), fn ($q, $u) => $q->where('user_id', $u))
            ->latest('id')->paginate(50)->withQueryString();
        $types = LedgerEntry::select('type')->distinct()->pluck('type');

        return view('admin.ledger', compact('entries', 'types'));
    }
}
