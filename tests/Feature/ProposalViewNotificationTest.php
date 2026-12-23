<?php

namespace Tests\Feature;

use App\Models\Push\PushSubscription;
use App\Models\Role;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartEvent;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use App\Services\Push\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProposalViewNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Mobile Safari/537.36';

    private FakePushSender $push;

    private User $admin;

    private User $owner;

    private Prospect $prospect;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.web_push' => ['public_key' => 'pub', 'private_key' => 'priv', 'subject' => 'https://example.com']]);
        $this->app->instance(PushSender::class, $this->push = new FakePushSender);

        $this->admin = User::firstOrFail();
        $this->owner = User::factory()->create(['role' => 'salesperson', 'status' => 'active']);
        $this->actingAs($this->admin)->post('/admin/prospects', [
            'link_url' => 'https://127.0.0.1', 'essentials_price' => 14999, 'plus_price' => 24999, 'business_name' => 'Bark & Bath',
            'contact_name' => 'Asha', 'template_id' => SmartPageTemplate::firstOrFail()->id,
        ])->assertSessionHasNoErrors();
        $this->prospect = Prospect::latest('id')->firstOrFail();
        $this->prospect->update(['salesperson_id' => $this->owner->id]);
        auth()->logout();
        $this->device($this->owner);
        $this->device($this->admin);
        $this->freezeSecond();
    }

    private function device(User $user, ?string $name = null): string
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/'.($name ?? $user->id);
        PushSubscription::create([
            'user_id' => $user->id, 'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hash($endpoint),
            'p256dh' => 'p', 'auth' => 'a', 'content_encoding' => 'aes128gcm',
        ]);

        return $endpoint;
    }

    /** One event from the client's page. Each page load has its own session id. */
    private function event(string $session, string $type = 'page_opened', string $agent = self::BROWSER): TestResponse
    {
        return $this->postJson('/'.$this->prospect->smartLink->id.'/track', ['session_id' => $session, 'event_type' => $type], ['User-Agent' => $agent])->assertOk();
    }

    private function open(string $agent = self::BROWSER): string
    {
        $this->event($session = (string) Str::uuid(), 'page_opened', $agent);

        return $session;
    }

    public function test_owner_and_admins_are_told_who_is_viewing(): void
    {
        $this->open();

        $this->assertEqualsCanonicalizing([$this->owner->id, $this->admin->id], $this->push->userIds());
        $this->assertSame([
            'title' => 'Proposal opened',
            'body' => 'Asha (Bark & Bath) is viewing your proposal',
            'url' => "/admin/prospects/{$this->prospect->id}",
            'tag' => 'prospect-'.$this->prospect->id,
        ], $this->push->sent[0][1]);
    }

    public function test_business_name_alone_without_a_contact_and_admin_owner_is_told_once(): void
    {
        $this->prospect->update(['contact_name' => null, 'salesperson_id' => $this->admin->id]);
        $this->open();

        $this->assertSame([$this->admin->id], $this->push->userIds());
        $this->assertSame('Bark & Bath is viewing your proposal', $this->push->sent[0][1]['body']);
    }

    public function test_only_people_who_may_see_the_prospect_now_are_told(): void
    {
        $other = User::factory()->create(['role' => 'salesperson', 'status' => 'active']);
        $offAdmin = User::factory()->create(['role' => 'admin', 'status' => 'inactive']);
        $this->device($other);
        $this->device($offAdmin);
        Role::where('slug', 'salesperson')->update(['status' => 'inactive']);
        $this->open();
        $this->assertSame([$this->admin->id], $this->push->userIds());

        Role::where('slug', 'salesperson')->update(['status' => 'active']);
        $this->owner->update(['status' => 'inactive']);
        $this->travel(31)->minutes();
        $this->open();
        $this->assertSame([$this->admin->id, $this->admin->id], $this->push->userIds());
    }

    public function test_link_goes_to_the_dashboard_when_the_role_cannot_open_the_prospect(): void
    {
        Role::where('slug', 'salesperson')->update(['menus' => json_encode(['bookings'])]);
        $this->open();

        $this->assertSame('/admin', collect($this->push->sent)->firstWhere(0, $this->owner->id)[1]['url']);
    }

    public function test_once_per_visit_however_long_it_lasts(): void
    {
        $session = $this->open();
        $this->event($session, 'section_viewed');

        // Two hours of reading and refreshing, never away for 30 minutes.
        foreach (range(1, 6) as $i) {
            $this->travel(20)->minutes();
            $i % 2 ? $this->event($session, 'section_viewed') : $session = $this->open();
        }

        $this->assertCount(2, $this->push->sent);
    }

    public function test_return_after_thirty_minutes_away_notifies_again(): void
    {
        $this->open();
        $this->travel(29)->minutes();
        $this->open();
        $this->assertCount(2, $this->push->sent);

        $this->travel(30)->minutes();
        $this->open();
        $this->open();
        $this->assertCount(4, $this->push->sent);
    }

    public function test_closing_an_old_idle_tab_does_not_notify(): void
    {
        $session = $this->open();
        $this->travel(50)->minutes();
        $this->event($session, 'time_spent');

        $this->assertCount(2, $this->push->sent);
    }

    public function test_first_event_counts_even_if_it_is_not_page_opened(): void
    {
        $session = (string) Str::uuid();
        $this->event($session, 'section_viewed');
        $this->event($session, 'page_opened');

        $this->assertCount(2, $this->push->sent);
    }

    public function test_each_link_has_its_own_window(): void
    {
        $this->open();
        $this->actingAs($this->admin)->post('/admin/prospects', [
            'link_url' => 'https://127.0.0.1', 'essentials_price' => 1, 'plus_price' => 2, 'business_name' => 'Other', 'template_id' => SmartPageTemplate::firstOrFail()->id,
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->prospect = Prospect::latest('id')->firstOrFail();
        $this->open();

        $this->assertCount(3, $this->push->sent);
    }

    public function test_page_get_bots_and_staff_are_silent_and_do_not_use_up_the_visit(): void
    {
        $this->get($this->prospect->smartLink->publicUrl())->assertOk();

        foreach (['WhatsApp/2.23.20.0', 'facebookexternalhit/1.1', 'Mozilla/5.0 (compatible; Googlebot/2.1)', 'Mozilla/5.0 HeadlessChrome/140.0', ''] as $agent) {
            $this->open($agent);
        }

        $this->actingAs($this->owner);
        $this->open();
        auth()->logout();
        $this->assertSame([], $this->push->sent);

        $this->open('Mozilla/5.0 (Linux; Android 13; CUBOT NOTE 21) Chrome/140.0 Mobile Safari/537.36');
        $this->assertCount(2, $this->push->sent);
    }

    public function test_expired_device_is_removed(): void
    {
        $this->push->expired = $this->device($this->owner, 'old-phone');
        $this->open();

        $this->assertDatabaseCount('push_subscriptions', 2);
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $this->push->expired]);
    }

    public function test_one_failing_device_does_not_stop_tracking_or_the_others(): void
    {
        $this->push->failing = PushSubscription::where('user_id', $this->owner->id)->value('endpoint');
        $this->open();

        $this->assertSame([$this->admin->id], $this->push->userIds());
        $this->assertSame(1, SmartEvent::where('event_type', 'page_opened')->count());
        $this->assertDatabaseCount('push_subscriptions', 2);
    }

    public function test_silent_without_keys(): void
    {
        config(['services.web_push.public_key' => null]);
        $this->open();

        $this->assertSame([], $this->push->sent);
        $this->assertNull($this->prospect->smartLink->fresh()->client_active_at);
    }
}
