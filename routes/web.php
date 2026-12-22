<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Advertiser;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\PostbackController;
use App\Http\Controllers\Worker;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallController::class, 'show'])->name('install');
Route::post('/install', [InstallController::class, 'install'])->middleware('throttle:10,1');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lang/{locale}', [HomeController::class, 'locale'])->name('locale');
Route::get('/page/{page}', [HomeController::class, 'page'])->name('page');
Route::get('/nasil-calisir', [HomeController::class, 'how'])->name('how');
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'send'])->name('contact.send')->middleware('throttle:5,10');
Route::match(['get', 'post'], '/postback/{slug}', [PostbackController::class, 'handle'])->name('postback');
Route::post('/payment/paytr/callback', [PostbackController::class, 'paytr'])->name('paytr.callback');
Route::post('/payment/iyzico/callback', [PostbackController::class, 'iyzico'])->name('iyzico.callback');
Route::post('/payment/shopier/webhook', [PostbackController::class, 'shopier'])->name('shopier.webhook')->middleware('throttle:120,1');
Route::get('/cron/{token}', [PostbackController::class, 'cron'])->name('cron');
Route::get('/live-feed', [Worker\CommunityController::class, 'feed'])->name('live-feed')->middleware(['feature:live_feed', 'throttle:60,1']);
Route::get('/manifest.webmanifest', [HomeController::class, 'manifest'])->name('manifest')->middleware('feature:pwa');
// .js uzantısı yok: nginx'li sunucular .js'yi statik dosya sanıp PHP'ye göndermiyor
Route::get('/service-worker', [HomeController::class, 'serviceWorker'])->name('sw');
Route::get('/sw.js', [HomeController::class, 'serviceWorker']); // eski kayıtlar (Apache)

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->name('password.update')->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify')->middleware('signed');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])->name('verification.send')->middleware('throttle:3,1');
});

Route::middleware(['auth', 'email.verified'])->group(function () {
    Route::post('/profile/phone/send', [VerificationController::class, 'sendPhoneCode'])->name('phone.send')->middleware('throttle:5,1');
    Route::post('/profile/phone/verify', [VerificationController::class, 'verifyPhone'])->name('phone.verify')->middleware('throttle:10,1');
    Route::get('/proof/{claim}', [HomeController::class, 'proof'])->name('proof');

    // Görev yapan
    Route::get('/dashboard', Worker\DashboardController::class)->name('dashboard');
    Route::get('/tasks', [Worker\TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks/{campaign}/claim', [Worker\TaskController::class, 'claim'])->name('tasks.claim')->middleware('throttle:30,1');
    Route::post('/tasks/{campaign}/hide', [Worker\TaskController::class, 'hide'])->name('tasks.hide');
    Route::get('/my-tasks', [Worker\TaskController::class, 'mine'])->name('my-tasks.index');
    Route::get('/my-tasks/{claim}', [Worker\TaskController::class, 'show'])->name('my-tasks.show');
    Route::post('/my-tasks/{claim}/submit', [Worker\TaskController::class, 'submit'])->name('my-tasks.submit')->middleware('throttle:20,1');
    Route::post('/my-tasks/{claim}/verify', [Worker\VerifyController::class, 'check'])->name('my-tasks.verify')->middleware('throttle:10,1');
    Route::get('/connect/google', [Worker\VerifyController::class, 'google'])->name('connect.google');
    Route::get('/oauth/google/callback', [Worker\VerifyController::class, 'googleCallback'])->name('oauth.google.callback');
    Route::get('/connect/telegram/callback', [Worker\VerifyController::class, 'telegramCallback'])->name('connect.telegram.callback');
    Route::post('/connect/{provider}/remove', [Worker\VerifyController::class, 'unlink'])->name('connect.remove')->whereIn('provider', ['google', 'telegram']);
    Route::post('/my-tasks/{claim}/cancel', [Worker\TaskController::class, 'cancel'])->name('my-tasks.cancel');
    Route::get('/offers', [Worker\TaskController::class, 'offerwalls'])->name('offers');
    Route::get('/wallet', [Worker\WalletController::class, 'index'])->name('wallet');
    Route::post('/wallet/withdraw', [Worker\WalletController::class, 'withdraw'])->name('wallet.withdraw')->middleware('throttle:10,1');
    Route::get('/referrals', [Worker\WalletController::class, 'referrals'])->name('referrals');
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/{id}', [\App\Http\Controllers\NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/push/subscribe', [\App\Http\Controllers\PushController::class, 'subscribe'])->name('push.subscribe')->middleware('throttle:20,1');
    Route::post('/push/unsubscribe', [\App\Http\Controllers\PushController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::get('/support', [\App\Http\Controllers\TicketController::class, 'index'])->name('support.index');
    Route::get('/support/new', [\App\Http\Controllers\TicketController::class, 'create'])->name('support.create');
    Route::post('/support', [\App\Http\Controllers\TicketController::class, 'store'])->name('support.store')->middleware('throttle:5,1');
    Route::get('/support/{ticket}', [\App\Http\Controllers\TicketController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [\App\Http\Controllers\TicketController::class, 'reply'])->name('support.reply')->middleware('throttle:10,1');
    Route::post('/support/{ticket}/close', [\App\Http\Controllers\TicketController::class, 'close'])->name('support.close');
    Route::get('/rewards', [Worker\RewardController::class, 'index'])->name('rewards');
    Route::post('/rewards/checkin', [Worker\RewardController::class, 'checkin'])->name('rewards.checkin')->middleware('throttle:10,1');
    Route::post('/rewards/goal/{goal}', [Worker\RewardController::class, 'goal'])->name('rewards.goal')->middleware('throttle:20,1');
    Route::post('/rewards/chest', [Worker\RewardController::class, 'chest'])->name('rewards.chest')->middleware('throttle:10,1');
    Route::post('/rewards/onboarding', [Worker\RewardController::class, 'onboarding'])->name('rewards.onboarding')->middleware('throttle:10,1');
    Route::get('/leaderboard', [Worker\RewardController::class, 'leaderboard'])->name('leaderboard');
    // Topluluk (her biri panelden aç/kapa)
    Route::middleware('feature:chat')->group(function () {
        Route::get('/chat/{room?}', [Worker\ChatController::class, 'index'])->name('chat');
        Route::get('/chat/{room}/messages', [Worker\ChatController::class, 'messages'])->name('chat.messages');
        Route::post('/chat/{room}/send', [Worker\ChatController::class, 'send'])->name('chat.send')->middleware('throttle:30,1');
        Route::post('/chat/{room}/join', [Worker\ChatController::class, 'join'])->name('chat.join');
        Route::post('/chat/{room}/leave', [Worker\ChatController::class, 'leave'])->name('chat.leave');
    });
    Route::get('/badges', [Worker\CommunityController::class, 'badges'])->name('badges')->middleware('feature:badges');
    Route::middleware('feature:social_accounts')->group(function () {
        Route::post('/profile/social', [Worker\CommunityController::class, 'addSocial'])->name('social.add')->middleware('throttle:20,1');
        Route::post('/profile/social/{account}/remove', [Worker\CommunityController::class, 'removeSocial'])->name('social.remove');
    });
    Route::get('/wheel', [Worker\CommunityController::class, 'wheel'])->name('wheel')->middleware('feature:wheel');
    Route::post('/wheel/spin', [Worker\CommunityController::class, 'spin'])->name('wheel.spin')->middleware(['feature:wheel', 'throttle:20,1']);
    Route::middleware('feature:town')->group(function () {
        Route::get('/sato', [Worker\CommunityController::class, 'town'])->name('town');
        Route::redirect('/town', '/sato', 301);
        Route::post('/town/avatar', [Worker\CommunityController::class, 'avatar'])->name('town.avatar');
        Route::post('/town/castle', [Worker\CommunityController::class, 'castle'])->name('town.castle');
        Route::post('/town/buy/{item}', [Worker\CommunityController::class, 'buy'])->name('town.buy')->middleware('throttle:20,1');
        Route::post('/town/equip/{item}', [Worker\CommunityController::class, 'equip'])->name('town.equip');
    });
    Route::get('/profile', [Worker\ProfileController::class, 'edit'])->name('profile');
    Route::post('/profile', [Worker\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [Worker\ProfileController::class, 'password'])->name('profile.password');

    // Görev veren
    Route::prefix('advertiser')->name('advertiser.')->group(function () {
        Route::get('/', [Advertiser\CampaignController::class, 'dashboard'])->name('dashboard');
        Route::get('/campaigns', [Advertiser\CampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campaigns/create', [Advertiser\CampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campaigns', [Advertiser\CampaignController::class, 'store'])->name('campaigns.store')->middleware('throttle:20,1');
        Route::get('/campaigns/{campaign}', [Advertiser\CampaignController::class, 'show'])->name('campaigns.show');
        Route::post('/campaigns/{campaign}/toggle', [Advertiser\CampaignController::class, 'toggle'])->name('campaigns.toggle');
        Route::post('/campaigns/{campaign}/cancel', [Advertiser\CampaignController::class, 'cancel'])->name('campaigns.cancel');
        Route::post('/campaigns/{campaign}/bulk-approve', [Advertiser\CampaignController::class, 'bulkApprove'])->name('campaigns.bulk');
        Route::post('/claims/{claim}/review', [Advertiser\CampaignController::class, 'review'])->name('claims.review');
        Route::get('/balance', [Advertiser\BalanceController::class, 'index'])->name('balance');
        Route::post('/balance/card', [Advertiser\BalanceController::class, 'card'])->name('balance.card')->middleware('throttle:10,1');
        Route::post('/balance/shopier-check', [Advertiser\BalanceController::class, 'shopierCheck'])->name('balance.shopier-check')->middleware('throttle:6,1');
        Route::post('/balance/deposit', [Advertiser\BalanceController::class, 'deposit'])->name('balance.deposit')->middleware('throttle:10,1');
    });

    // Yönetim
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::post('/support-box/dismiss', [Admin\DashboardController::class, 'dismissSupport'])->name('support.dismiss');
        Route::post('/push-test', [\App\Http\Controllers\PushController::class, 'test'])->name('push.test');
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/balance', [Admin\UserController::class, 'balance'])->name('users.balance');
        Route::post('/users/{user}/ban', [Admin\UserController::class, 'ban'])->name('users.ban');
        Route::get('/campaigns', [Admin\CampaignController::class, 'index'])->name('campaigns.index');
        Route::post('/campaigns/{campaign}', [Admin\CampaignController::class, 'action'])->name('campaigns.action');
        Route::get('/claims', [Admin\CampaignController::class, 'claims'])->name('claims.index');
        Route::post('/claims', [Admin\CampaignController::class, 'review'])->name('claims.review');
        Route::get('/withdrawals', [Admin\FinanceController::class, 'withdrawals'])->name('withdrawals.index');
        Route::post('/withdrawals/{withdrawal}', [Admin\FinanceController::class, 'withdrawalAction'])->name('withdrawals.action');
        Route::get('/deposits', [Admin\FinanceController::class, 'deposits'])->name('deposits.index');
        Route::post('/deposits/{deposit}', [Admin\FinanceController::class, 'depositAction'])->name('deposits.action');
        Route::get('/ledger', [Admin\FinanceController::class, 'ledger'])->name('ledger');
        Route::get('/catalog', [Admin\CatalogController::class, 'index'])->name('catalog');
        Route::post('/catalog/platform/{platform?}', [Admin\CatalogController::class, 'savePlatform'])->name('catalog.platform');
        Route::post('/catalog/type/{type?}', [Admin\CatalogController::class, 'saveType'])->name('catalog.type');
        Route::get('/offerwalls', [Admin\OfferwallController::class, 'index'])->name('offerwalls');
        Route::post('/offerwalls/{network?}', [Admin\OfferwallController::class, 'save'])->name('offerwalls.save');
        Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::post('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-telegram', [Admin\SettingController::class, 'testTelegram'])->name('settings.testtelegram');
        Route::post('/settings/shopier-webhook', [Admin\SettingController::class, 'shopierWebhook'])->name('settings.shopier');
        Route::post('/settings/test-mail', [Admin\SettingController::class, 'testMail'])->name('settings.testmail');
        Route::get('/tickets', [\App\Http\Controllers\TicketController::class, 'adminIndex'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [\App\Http\Controllers\TicketController::class, 'adminShow'])->name('tickets.show');
        Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\TicketController::class, 'adminReply'])->name('tickets.reply');
        Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'adminIndex'])->name('contact.index');
        Route::post('/contact/{message}/read', [\App\Http\Controllers\ContactController::class, 'adminRead'])->name('contact.read');
        Route::post('/contact/{message}/delete', [\App\Http\Controllers\ContactController::class, 'adminDelete'])->name('contact.delete');
        Route::get('/fraud', [Admin\FraudController::class, 'index'])->name('fraud');
        Route::post('/fraud/settings', [Admin\FraudController::class, 'settings'])->name('fraud.settings');
        Route::post('/fraud/{signal}/resolve', [Admin\FraudController::class, 'resolve'])->name('fraud.resolve');
        Route::post('/users/{user}/recalc', [Admin\FraudController::class, 'recalc'])->name('users.recalc');
        Route::get('/rewards', [Admin\RewardController::class, 'index'])->name('rewards');
        Route::post('/rewards/settings', [Admin\RewardController::class, 'settings'])->name('rewards.settings');
        Route::post('/rewards/goal/{goal?}', [Admin\RewardController::class, 'saveGoal'])->name('rewards.goal');
        Route::get('/announcements', [Admin\ContentController::class, 'announcements'])->name('announcements');
        Route::post('/announcements/{announcement?}', [Admin\ContentController::class, 'saveAnnouncement'])->name('announcements.save');
        Route::get('/translations', [Admin\ContentController::class, 'translations'])->name('translations');
        Route::post('/translations', [Admin\ContentController::class, 'saveTranslations'])->name('translations.save');
        Route::get('/logs', [Admin\ContentController::class, 'logs'])->name('logs');
        Route::get('/community', [Admin\CommunityController::class, 'index'])->name('community');
        Route::post('/community/settings', [Admin\CommunityController::class, 'settings'])->name('community.settings');
        Route::post('/community/room/{room?}', [Admin\CommunityController::class, 'saveRoom'])->name('community.room');
        Route::post('/community/message/{message}/delete', [Admin\CommunityController::class, 'deleteMessage'])->name('community.message.delete');
        Route::post('/community/mute/{user}', [Admin\CommunityController::class, 'mute'])->name('community.mute');
        Route::post('/community/badge/{badge?}', [Admin\CommunityController::class, 'saveBadge'])->name('community.badge');
        Route::post('/community/segment/{segment?}', [Admin\CommunityController::class, 'saveSegment'])->name('community.segment');
        Route::post('/community/castle/{castle}', [Admin\CommunityController::class, 'saveCastle'])->name('community.castle');
        Route::post('/community/item/{item?}', [Admin\CommunityController::class, 'saveItem'])->name('community.item');
        Route::post('/community/boss', [Admin\CommunityController::class, 'saveBoss'])->name('community.boss');
        Route::post('/community/boss/{boss}/cancel', [Admin\CommunityController::class, 'cancelBoss'])->name('community.boss.cancel');
        Route::get('/license', [Admin\LicenseController::class, 'index'])->name('license');
        Route::post('/license', [Admin\LicenseController::class, 'save'])->name('license.save');
        Route::post('/license/check', [Admin\LicenseController::class, 'checkUpdate'])->name('license.check');
        Route::post('/license/install', [Admin\LicenseController::class, 'install'])->name('license.install');
    });
});
