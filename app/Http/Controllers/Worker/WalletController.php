<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $entries = $user->ledger()->where('wallet', 'earn')->latest('id')->paginate(20);
        $withdrawals = $user->withdrawals()->latest()->limit(10)->get();
        $methods = Withdrawal::enabledMethods();

        return view('worker.wallet', compact('user', 'entries', 'withdrawals', 'methods'));
    }

    public function withdraw(Request $request, WithdrawalService $service)
    {
        $data = $request->validate([
            'method' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'full_name' => ['nullable', 'string', 'max:100'],
            'iban' => ['nullable', 'string', 'max:40'],
            'papara_no' => ['nullable', 'string', 'max:20'],
        ]);
        $fields = Withdrawal::METHODS[$data['method']]['fields'] ?? [];
        $details = [];
        foreach ($fields as $f) {
            $v = trim((string) ($data[$f] ?? ''));
            if ($v === '') {
                return back()->withInput()->with('error', __('Lütfen ödeme bilgilerini eksiksiz doldurun.'));
            }
            $details[$f] = $f === 'iban' ? strtoupper(str_replace(' ', '', $v)) : $v;
        }
        if (isset($details['iban']) && ! preg_match('/^TR\d{24}$/', $details['iban'])) {
            return back()->withInput()->with('error', __('Geçerli bir TR IBAN girin.'));
        }
        try {
            $service->request($request->user(), $data['method'], (float) $data['amount'], $details);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $data['method'] === 'ad_balance'
            ? __('Tutar reklam bakiyene aktarıldı.')
            : __('Çekim talebin alındı. 48 saat içinde işlenecek.'));
    }

    public function referrals(Request $request)
    {
        $user = $request->user();
        $referrals = $user->referrals()->latest()->paginate(20);
        $earned = (float) $user->ledger()->where('type', 'referral')->sum('amount');

        return view('worker.referrals', compact('user', 'referrals', 'earned'));
    }
}
