<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TaskType;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\TaskService;
use App\Services\WalletService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::flush();
    }

    protected function makeUser(bool $admin = false): User
    {
        $u = User::create(['name' => 'A', 'username' => 'u'.uniqid(), 'email' => uniqid().'@t.test', 'password' => 'secret123']);
        if ($admin) {
            $u->forceFill(['role' => 'admin'])->save();
        }

        return $u->fresh();
    }

    public function test_ticket_flow_with_missing_earnings_form(): void
    {
        Http::fake();
        Settings::set(['telegram_bot_token' => 'T', 'telegram_admin_chat_id' => '42']);
        $u = $this->makeUser();
        $admin = $this->makeUser(true);
        $this->actingAs($u)->post('/support', ['category' => 'offerwall_missing', 'subject' => 'Anket', 'body' => 'Gelmedi'])
            ->assertSessionHasErrors('offer_name');
        $this->actingAs($u)->post('/support', ['category' => 'offerwall_missing', 'subject' => 'Anket', 'body' => 'Gelmedi',
            'network' => 'CPX Research', 'offer_name' => 'Survey 12', 'transaction_id' => 'abc'])->assertRedirect();
        $t = Ticket::first();
        $this->assertEquals('abc', $t->meta['transaction_id']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'api.telegram.org/botT/sendMessage') && $r['chat_id'] === '42');

        $other = $this->makeUser();
        $this->actingAs($other)->get("/support/{$t->id}")->assertForbidden();

        $this->actingAs($admin)->get('/admin/tickets')->assertOk()->assertSee('Anket');
        $this->actingAs($admin)->get("/admin/tickets/{$t->id}")->assertOk()->assertSee('Survey 12');
        $this->actingAs($admin)->post("/admin/tickets/{$t->id}/reply", ['body' => 'Ağa ilettik'])->assertSessionHas('success');
        $this->assertEquals('answered', $t->fresh()->status);
        $this->assertEquals(1, $u->unreadNotifications()->count());
        $this->actingAs($u)->get('/notifications')->assertOk()->assertSee('Anket');
        $this->assertEquals(0, $u->fresh()->unreadNotifications()->count());
    }

    public function test_task_approval_creates_notification(): void
    {
        $adv = $this->makeUser();
        app(WalletService::class)->credit($adv, 'ad', 100, 'deposit');
        $c = app(CampaignService::class)->create($adv, TaskType::first(), ['title' => 'Takip görevi', 'target_url' => 'https://x.test', 'quantity' => 10, 'unit_price' => 1]);
        $c->update(['status' => 'active']);
        $w = $this->makeUser();
        $t = app(TaskService::class);
        $cl = $t->claim($w, $c->fresh());
        $t->submit($cl, 'x', null);
        $t->approve($cl);
        $texts = $w->notifications()->get()->map(fn ($n) => \App\Notifications\SiteNotification::render($n->data))->implode(' | ');
        $this->assertStringContainsString('Takip görevi', $texts);
        $this->actingAs($w)->get('/dashboard')->assertOk()->assertSee('bi-bell', false);
    }
}
