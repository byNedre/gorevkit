<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use Illuminate\Http\Request;

class BalanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $entries = $user->ledger()->where('wallet', 'ad')->latest('id')->paginate(20);
        $deposits = $user->deposits()->latest()->limit(10)->get();

        if ($request->query('paytr') === 'ok') {
            session()->now('success', __('Ödemen alındı. Onaylandığında bakiyene birkaç saniye içinde eklenir.'));
        } elseif ($request->query('paytr') === 'fail') {
            session()->now('error', __('Ödeme tamamlanamadı. Tekrar deneyebilirsin.'));
        }
        $paytr = \App\Services\CardPayments::active();
        if ($request->query('iyzico') === 'ok') {
            session()->now('success', __('Ödemen alındı, bakiyene eklendi.'));
        } elseif ($request->query('iyzico') === 'fail') {
            session()->now('error', __('Ödeme tamamlanamadı.'));
        }

        $shopierPending = $paytr instanceof \App\Services\ShopierService
            ? $user->deposits()->where('method', 'shopier')->where('status', 'pending')->where('created_at', '>', now()->subDays(2))->latest()->first()
            : null;

        return view('advertiser.balance', compact('user', 'entries', 'deposits', 'shopierPending') + ['cardEnabled' => $paytr->enabled(), 'cardFee' => $paytr->feePercent()]);
    }

    /** Shopier: kullanıcı ödemeden döndüğünde "Ödemeyi kontrol et". */
    public function shopierCheck(Request $request, \App\Services\ShopierService $shopier)
    {
        try {
            $n = $shopier->sync($request->user());
        } catch (\Throwable $e) {
            report($e);
            $n = 0;
        }

        return $n > 0
            ? back()->with('success', __('Ödemen alındı, bakiyene eklendi.'))
            : back()->with('info', __('Ödemen henüz görünmüyor. Ödemeyi tamamladıysan birkaç dakika içinde otomatik eklenir.'));
    }

    public function card(Request $request)
    {
        $paytr = \App\Services\CardPayments::active();
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:'.max(1, (float) setting('min_deposit', 50)), 'max:100000']]);
        try {
            $r = $paytr->start($request->user(), (float) $data['amount'], $request);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (isset($r['redirect'])) {
            return redirect()->away($r['redirect']);
        }

        return view('advertiser.card', ['token' => $r['token'], 'deposit' => $r['deposit'], 'total' => $r['total']]);
    }

    public function deposit(Request $request)
    {
        abort_unless(setting('bank_deposit_enabled', '1') === '1', 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.(float) setting('min_deposit', 50), 'max:1000000'],
            'sender_name' => ['required', 'string', 'max:128'],
            'reference' => ['nullable', 'string', 'max:128'],
        ]);
        if ($request->user()->deposits()->where('status', 'pending')->count() >= 3) {
            return back()->with('error', __('Bekleyen çok fazla bildiriminiz var.'));
        }
        Deposit::create($data + ['user_id' => $request->user()->id, 'method' => 'bank', 'status' => 'pending']);
        app(\App\Services\TelegramService::class)->admin('deposit', 'Havale bildirimi: '.e($request->user()->username).' · '.money($data['amount']));

        return back()->with('success', __('Ödeme bildirimin alındı. Kontrol edildikten sonra bakiyene eklenecek.'));
    }
}
