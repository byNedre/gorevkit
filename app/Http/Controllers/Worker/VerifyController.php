<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\OauthLink;
use App\Models\TaskClaim;
use App\Services\AutoVerifyService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VerifyController extends Controller
{
    public function __construct(protected AutoVerifyService $verify) {}

    public function check(Request $request, TaskClaim $claim)
    {
        abort_unless($claim->user_id === $request->user()->id, 403);
        $claim->load('campaign.taskType');
        try {
            $ok = $this->verify->verifyAndApprove($claim);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        if (! $ok) {
            return back()->with('error', __('Henüz yapılmış görünmüyor. İşlemi yaptıktan sonra birkaç saniye bekleyip tekrar dene.'));
        }

        return redirect()->route('tasks.index')->with('success', __('Görev otomatik doğrulandı, kazancın bakiyene eklendi! (+:a)', ['a' => money($claim->reward)]));
    }

    public function google(Request $request)
    {
        abort_unless($this->verify->googleEnabled(), 404);
        $state = Str::random(32);
        session(['oauth_state' => $state, 'oauth_back' => url()->previous()]);

        return redirect()->away($this->verify->googleAuthUrl($state));
    }

    public function googleCallback(Request $request)
    {
        abort_unless($this->verify->googleEnabled(), 404);
        $back = session()->pull('oauth_back') ?: route('profile');
        $state = session()->pull('oauth_state');
        if (! $state || ! hash_equals($state, (string) $request->query('state')) || ! $request->query('code')) {
            return redirect($back)->with('error', __('Google bağlantısı iptal edildi.'));
        }
        try {
            $link = $this->verify->linkGoogle($request->user(), (string) $request->query('code'));
        } catch (\RuntimeException $e) {
            return redirect($back)->with('error', $e->getMessage());
        }

        return redirect($back)->with('success', __('YouTube hesabın bağlandı: :n', ['n' => $link->display_name]));
    }

    public function telegramCallback(Request $request)
    {
        abort_unless($this->verify->telegramEnabled(), 404);
        try {
            $link = $this->verify->linkTelegram($request->user(), $request->query());
        } catch (\RuntimeException $e) {
            return redirect()->route('profile')->with('error', $e->getMessage());
        }
        $back = $request->query('back');

        return redirect(is_string($back) && str_starts_with($back, url('/')) ? $back : route('profile'))
            ->with('success', __('Telegram hesabın bağlandı: :n', ['n' => $link->display_name]));
    }

    public function unlink(Request $request, string $provider)
    {
        OauthLink::where('user_id', $request->user()->id)->where('provider', $provider)->delete();

        return back()->with('success', __('Hesap bağlantısı kaldırıldı.'));
    }
}
