<?php

namespace App\Http\Controllers;

use App\Models\OfferwallNetwork;
use App\Offerwalls\InvalidPostback;
use App\Offerwalls\OfferwallManager;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PostbackController extends Controller
{
    public function handle(Request $request, string $slug, OfferwallManager $manager)
    {
        $network = OfferwallNetwork::where('slug', $slug)->where('is_active', true)->first();
        if (! $network) {
            return response('network', 404);
        }
        try {
            $manager->handle($request, $network);
        } catch (InvalidPostback $e) {
            Log::warning('Geçersiz postback', ['network' => $slug, 'reason' => $e->getMessage(), 'ip' => $request->ip()]);

            return response('invalid '.$e->getMessage(), 403);
        }

        return response($manager->driver($network)->successResponse(), 200);
    }

    public function paytr(Request $request, \App\Services\PaytrService $paytr)
    {
        if (! $paytr->callback($request)) {
            Log::warning('PayTR geçersiz bildirim', ['ip' => $request->ip(), 'oid' => $request->input('merchant_oid')]);

            return response('PAYTR notification failed: bad hash', 400);
        }

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }

    /** iyzico ödeme sonrası tarayıcıyı buraya POST eder (token ile). */
    public function iyzico(Request $request, \App\Services\IyzicoService $iyzico)
    {
        $r = $iyzico->callback($request);
        if ($r === 'invalid') {
            Log::warning('iyzico geçersiz dönüş', ['ip' => $request->ip()]);
        }

        return redirect()->route('advertiser.balance', ['iyzico' => $r === 'ok' ? 'ok' : 'fail']);
    }

    /** Shopier sipariş bildirimi (order.created). Shopier 5 sn içinde 200 bekler. */
    public function shopier(Request $request, \App\Services\ShopierService $shopier)
    {
        $r = $shopier->webhook($request);
        if ($r === 'invalid') {
            Log::warning('Shopier geçersiz imza', ['ip' => $request->ip()]);

            return response('invalid signature', 401);
        }

        return response('OK', 200);
    }

    /** cPanel cron: wget -q -O- https://site.com/cron/TOKEN */
    public function cron(string $token, TaskService $tasks)
    {
        abort_unless(setting('cron_token') && hash_equals((string) setting('cron_token'), $token), 404);

        \App\Support\Demo::resetIfDue();

        return response()->json($tasks->runMaintenance());
    }
}
