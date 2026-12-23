<?php

namespace Tests\Feature;

use App\Models\Push\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/push-subscription';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.web_push' => ['public_key' => 'pub', 'private_key' => 'priv', 'subject' => 'https://example.com']]);
    }

    private function salesperson(): User
    {
        return User::factory()->create(['role' => 'salesperson', 'status' => 'active']);
    }

    private function body(string $id = 'one', array $change = []): array
    {
        return [...[
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$id,
            'p256dh' => 'BA'.str_repeat('x', 85),
            'auth' => str_repeat('a', 22),
            'content_encoding' => 'aes128gcm',
        ], ...$change];
    }

    public function test_user_subscribes_once_per_device_and_unsubscribes(): void
    {
        $this->actingAs($user = $this->salesperson());

        $this->postJson(self::URL, $this->body())->assertNoContent();
        $this->postJson(self::URL, $this->body())->assertNoContent();
        $this->assertSame([$user->id], PushSubscription::pluck('user_id')->all());

        $this->deleteJson(self::URL, ['endpoint' => $this->body()['endpoint']])->assertNoContent();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_guest_and_unconfigured_site_cannot_subscribe(): void
    {
        $this->postJson(self::URL, $this->body())->assertUnauthorized();

        config(['services.web_push.private_key' => '']);
        $this->actingAs($this->salesperson())->postJson(self::URL, $this->body())->assertNotFound();
        $this->get('/admin')->assertOk()->assertDontSee('data-push-key', false)->assertDontSee('push-notifications.js');
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_only_real_push_services_are_accepted(): void
    {
        $this->actingAs($this->salesperson());

        foreach ([
            'http://fcm.googleapis.com/fcm/send/x', 'https://127.0.0.1/x', 'https://evil.com/fcm.googleapis.com/x',
            'https://fcm.googleapis.com.evil.com/x', 'https://evilfcm.googleapis.com/x', 'https://fcm.googleapis.com@evil.com/x',
            'https://fcm.googleapis.com:8080/x', 'https://evil.com\\.push.apple.com/x', 'https://evil.com#.push.apple.com/x',
            'https://notify.windows.com.evil.com/x', 'https://fcm.googleapis.com/'.str_repeat('x', 2000), 'https://fcm.googleapis.com/', ['x'],
        ] as $endpoint) {
            $this->postJson(self::URL, $this->body('x', ['endpoint' => $endpoint]))->assertJsonValidationErrorFor('endpoint');
        }
        $this->postJson(self::URL, $this->body('x', ['p256dh' => 'short']))->assertJsonValidationErrorFor('p256dh');
        $this->postJson(self::URL, $this->body('x', ['auth' => str_repeat('!', 22)]))->assertJsonValidationErrorFor('auth');
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_known_push_services_are_accepted(): void
    {
        $this->actingAs($this->salesperson());

        foreach (['https://updates.push.services.mozilla.com/wpush/v2/gAAA', 'https://web.push.apple.com/QGx', 'https://wns2-pn1p.notify.windows.com/w/?token=BQ%2b%3d'] as $endpoint) {
            $this->postJson(self::URL, $this->body('x', ['endpoint' => $endpoint]))->assertNoContent();
        }
    }

    public function test_shared_device_moves_to_the_new_user_and_others_cannot_remove_it(): void
    {
        [$first, $second] = [$this->salesperson(), $this->salesperson()];
        $this->actingAs($first)->postJson(self::URL, $this->body())->assertNoContent();

        $this->actingAs($second)->deleteJson(self::URL, ['endpoint' => $this->body()['endpoint']])->assertNoContent();
        $this->assertSame([$first->id], PushSubscription::pluck('user_id')->all());

        $this->postJson(self::URL, $this->body())->assertNoContent();
        $this->assertSame([$second->id], PushSubscription::pluck('user_id')->all());
    }

    public function test_a_user_keeps_only_the_ten_newest_devices(): void
    {
        $user = $this->salesperson();

        foreach (range(1, 12) as $i) {
            $this->flushSession();
            $this->actingAs($user)->postJson(self::URL, $this->body("d{$i}"))->assertNoContent();
        }

        $this->assertSame(array_map(fn ($i) => "https://fcm.googleapis.com/fcm/send/d{$i}", range(3, 12)), PushSubscription::orderBy('id')->pluck('endpoint')->all());
    }

    public function test_new_endpoint_in_the_same_session_replaces_the_old_one(): void
    {
        $this->actingAs($this->salesperson());
        $this->postJson(self::URL, $this->body('old'))->assertNoContent();
        $this->postJson(self::URL, $this->body('new'))->assertNoContent();

        $this->assertSame([$this->body('new')['endpoint']], PushSubscription::pluck('endpoint')->all());
    }

    public function test_logout_removes_only_this_device_and_login_can_add_it_again(): void
    {
        $user = $this->salesperson();
        $this->actingAs($user)->postJson(self::URL, $this->body('phone'))->assertNoContent();
        $this->flushSession();
        $this->actingAs($user)->postJson(self::URL, $this->body('laptop'))->assertNoContent();
        $this->get('/admin')->assertSee('data-push-saved="'.$this->body('laptop')['endpoint'].'"', false);

        $this->post('/admin/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame([$this->body('phone')['endpoint']], PushSubscription::pluck('endpoint')->all());

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertSee('data-push-saved=""', false);
        $this->postJson(self::URL, $this->body('laptop'))->assertNoContent();
        $this->assertDatabaseCount('push_subscriptions', 2);
    }

    public function test_logout_uses_the_endpoint_from_the_browser_when_the_session_is_new(): void
    {
        $user = $this->salesperson();
        $this->actingAs($user)->postJson(self::URL, $this->body())->assertNoContent();
        $this->flushSession();

        $this->actingAs($user)->post('/admin/logout', ['push_endpoint' => $this->body()['endpoint']])->assertRedirect('/login');
        $this->assertDatabaseCount('push_subscriptions', 0);
        $this->actingAs($user)->post('/admin/logout', ['push_endpoint' => ['x']])->assertRedirect('/login');
    }
}
