<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\DailyGoal;
use App\Models\LeaderboardPayout;
use App\Models\OfferwallNetwork;
use App\Models\TaskType;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\RewardService;
use App\Services\TaskService;
use App\Services\WalletService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::flush();
    }

    protected function makeUser(array $a = []): User
    {
        return User::create(array_merge(['name' => 'A', 'username' => 'u'.uniqid(), 'email' => uniqid().'@t.test', 'password' => 'secret123'], $a))->fresh();
    }

    protected ?User $adv = null;

    protected function doTask(User $w, bool $approve = true): void
    {
        $adv = $this->adv ??= tap($this->makeUser(), fn ($u) => app(WalletService::class)->credit($u, 'ad', 5000, 'deposit'));
        $c = app(CampaignService::class)->create($adv, TaskType::first(), ['title' => 'T', 'target_url' => 'https://x.test', 'quantity' => 10, 'unit_price' => 1]);
        $c->update(['status' => 'active']);
        $t = app(TaskService::class);
        $cl = $t->claim($w, $c->fresh());
        $t->submit($cl, 'x', null);
        if ($approve) {
            $t->approve($cl);
        }
    }

    public function test_checkin_requires_activity_and_builds_streak_with_shield(): void
    {
        $u = $this->makeUser();
        $this->actingAs($u)->post('/rewards/checkin')->assertSessionHas('error');
        $this->doTask($u, false);
        $this->actingAs($u)->post('/rewards/checkin')->assertSessionHas('success');
        $this->actingAs($u)->post('/rewards/checkin')->assertSessionHas('error'); // günde bir kez
        $u->refresh();
        $this->assertEquals(1, $u->streak);
        $this->assertEquals(0.10, (float) $u->earn_balance);

        // 2 gün sonra (1 gün kaçırdı): koruma hakkıyla seri sürer
        $this->travel(2)->days();
        $this->doTask($u, false);
        app(RewardService::class)->checkin($u->fresh());
        $u->refresh();
        $this->assertEquals(2, $u->streak);
        $this->assertEquals(0, $u->streak_shields);

        // 3 gün daha kaçırdı: seri sıfırlanır
        $this->travel(4)->days();
        $this->doTask($u, false);
        app(RewardService::class)->checkin($u->fresh());
        $this->assertEquals(1, $u->fresh()->streak);
        $this->assertEquals(2, $u->fresh()->best_streak);
    }

    public function test_goals_and_chest(): void
    {
        DailyGoal::whereIn('metric', ['surveys_count', 'offers_count'])->delete();
        Settings::set(['goals_chest_reward' => '1.00']);
        $u = $this->makeUser();
        $goal = DailyGoal::where('metric', 'tasks_submitted')->first();
        $this->actingAs($u)->post("/rewards/goal/{$goal->id}")->assertSessionHas('error');
        $this->doTask($u);
        $this->doTask($u);
        $this->doTask($u);
        $before = (float) $u->fresh()->earn_balance;
        $this->actingAs($u)->post('/rewards/chest')->assertSessionHas('error');
        foreach (DailyGoal::all() as $g) {
            $this->actingAs($u)->post("/rewards/goal/{$g->id}")->assertSessionHas('success');
        }
        $this->actingAs($u)->post("/rewards/goal/{$goal->id}")->assertSessionHas('error');
        $this->actingAs($u)->post('/rewards/chest')->assertSessionHas('success');
        $this->assertEqualsWithDelta($before + 0.10 + 0.25 + 1.00, (float) $u->fresh()->earn_balance, 0.001);
        $this->actingAs($u)->get('/rewards')->assertOk();
    }

    public function test_survey_goals_hidden_without_active_wall(): void
    {
        $u = $this->makeUser();
        $metrics = collect(app(RewardService::class)->goals($u))->pluck('goal.metric');
        $this->assertNotContains('surveys_count', $metrics);
        OfferwallNetwork::where('slug', 'cpx')->update(['is_active' => true]);
        $metrics = collect(app(RewardService::class)->goals($u))->pluck('goal.metric');
        $this->assertContains('surveys_count', $metrics);
    }

    public function test_onboarding(): void
    {
        $u = $this->makeUser();
        $this->actingAs($u)->post('/rewards/onboarding')->assertSessionHas('error');
        $u->forceFill(['city' => 'İzmir', 'gender' => 'female', 'birth_date' => '1995-01-01', 'email_verified_at' => now()])->save();
        $this->doTask($u);
        $this->actingAs($u->fresh())->post('/rewards/onboarding')->assertSessionHas('error'); // sosyal hesap adımı eksik
        foreach (\App\Models\Platform::limit(2)->pluck('id') as $i => $pid) {
            \App\Models\SocialAccount::create(['user_id' => $u->id, 'platform_id' => $pid, 'handle' => 'hesap'.$i.$u->id]);
        }
        $this->actingAs($u->fresh())->post('/rewards/onboarding')->assertSessionHas('success');
        $this->actingAs($u->fresh())->post('/rewards/onboarding')->assertSessionHas('error');
    }

    public function test_weekly_leaderboard_pays_once(): void
    {
        $a = $this->makeUser();
        $b = $this->makeUser();
        $this->travel(-7)->days();
        $this->doTask($a);
        $this->doTask($a);
        $this->doTask($b);
        $this->travelBack();
        $before = (float) $a->fresh()->earn_balance;
        $this->assertEquals(2, app(RewardService::class)->payLastWeek());
        $this->actingAs($a)->get('/leaderboard?week=last')->assertOk()->assertSee($a->username);
        $this->assertEquals(0, app(RewardService::class)->payLastWeek());
        $this->assertEquals($before + 50, (float) $a->fresh()->earn_balance);
        $this->assertEquals(1, LeaderboardPayout::where('user_id', $b->id)->value('rank') - 1);
    }

    public function test_level_bonus_on_offerwall(): void
    {
        $u = $this->makeUser();
        $u->forceFill(['xp' => 350])->save(); // seviye 4 => +%3
        $n = OfferwallNetwork::where('slug', 'cpx')->first();
        $n->update(['secret_key' => 's', 'is_active' => true, 'usd_rate' => 100, 'user_share' => 100]);
        $this->get('/postback/cpx?'.http_build_query(['status' => 1, 'trans_id' => 'X', 'user_id' => $u->id, 'amount_usd' => 1, 'hash' => md5('X-s')]))->assertOk();
        $this->assertEquals(103.00, (float) $u->fresh()->earn_balance);
    }
}
