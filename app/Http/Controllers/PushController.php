<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\Request;

class PushController extends Controller
{
    public function subscribe(Request $request, WebPushService $push)
    {
        abort_unless($push->enabled(), 404);
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'starts_with:https://', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);
        if (PushSubscription::where('user_id', $request->user()->id)->count() >= 10) {
            PushSubscription::where('user_id', $request->user()->id)->oldest('id')->first()?->delete();
        }
        $push->subscribe($request->user(), $data, $request->userAgent());

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request)
    {
        $endpoint = (string) $request->input('endpoint');
        PushSubscription::where('user_id', $request->user()->id)->where('endpoint_hash', hash('sha256', $endpoint))->delete();

        return response()->json(['ok' => true]);
    }

    /** Yönetici: kendine deneme bildirimi. */
    public function test(Request $request, WebPushService $push)
    {
        $n = $push->sendToUser($request->user(), (string) setting('site_name'), __('Deneme bildirimi: tarayıcı bildirimleri çalışıyor.'), url('/admin'));

        return back()->with($n ? 'success' : 'error', $n ? __(':n cihaza gönderildi.', ['n' => $n]) : __('Gönderilemedi. Önce bu tarayıcıda bildirimleri açın.'));
    }
}
