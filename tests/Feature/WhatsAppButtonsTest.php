<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppButtonsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.whatsapp' => ['base_url' => 'https://wa.test', 'key' => 'test-key']]);
    }

    public static function actions(): array
    {
        return [['restart', 'Could not restart WhatsApp. Please try again.'], ['logout', 'Could not log out WhatsApp. Please try again.']];
    }

    #[DataProvider('actions')]
    public function test_button_calls_the_service(string $action): void
    {
        Http::fake(["https://wa.test/{$action}" => Http::response(['success' => true])]);

        $this->actingAs(User::firstOrFail())->postJson("/admin/settings/whatsapp/{$action}")->assertOk()->assertJson(['message' => null]);

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r->url() === "https://wa.test/{$action}" && $r->hasHeader('x-api-key', 'test-key'));
    }

    #[DataProvider('actions')]
    public function test_failures_show_a_simple_message(string $action, string $message): void
    {
        $this->actingAs(User::firstOrFail());
        Http::fake(["https://wa.test/{$action}" => Http::sequence()
            ->push(['success' => false, 'message' => 'EPERM /var/www/secret'], 500)
            ->push(['success' => false, 'message' => 'EPERM /var/www/secret'])
            ->whenEmpty(fn () => throw new ConnectionException('cURL error 28 wa.test'))]);

        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/admin/settings/whatsapp/{$action}")->assertStatus(502)->assertExactJson(['message' => $message]);
        }
    }

    public function test_second_logout_while_one_is_running(): void
    {
        Http::fake(['https://wa.test/logout' => Http::response(['success' => false], 409)]);

        $this->actingAs(User::firstOrFail())->postJson('/admin/settings/whatsapp/logout')
            ->assertStatus(502)->assertJson(['message' => 'A logout is already running. Wait a few seconds, then press Refresh.']);
    }

    #[DataProvider('actions')]
    public function test_only_users_with_the_menu_can_press_it(string $action): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        $url = "/admin/settings/whatsapp/{$action}";
        $this->postJson($url)->assertUnauthorized();

        $role = Role::create(['name' => 'Custom', 'slug' => 'custom', 'menus' => ['prospects'], 'status' => 'active']);
        $user = User::factory()->create(['role' => 'custom', 'status' => 'active']);
        $this->actingAs($user)->postJson($url)->assertForbidden();
        Http::assertNothingSent();

        $role->update(['menus' => ['whatsapp']]);
        $this->actingAs($user->fresh())->postJson($url)->assertOk();
        $this->actingAs($user->fresh())->get($url)->assertStatus(405);
    }

    public function test_buttons_need_a_configured_service(): void
    {
        $this->actingAs(User::firstOrFail());
        $this->get('/admin/settings/whatsapp-scan')->assertOk()->assertSee('Refresh')->assertSee('Restart')
            ->assertSee(route('admin.whatsapp.logout'))->assertDontSee('test-key')->assertDontSee('wa.test');

        config(['services.whatsapp' => ['base_url' => null, 'key' => null]]);
        Http::fake();
        $this->get('/admin/settings/whatsapp-scan')->assertOk()->assertDontSee('data-wa-action="', false);
        $this->postJson('/admin/settings/whatsapp/restart')->assertStatus(502)->assertJson(['message' => 'WhatsApp service is not configured.']);
        Http::assertNothingSent();
    }

    public function test_starting_service_says_it_is_connecting(): void
    {
        Http::fake(['https://wa.test/status' => Http::response(['connected' => false, 'state' => 'starting']), 'https://wa.test/qr' => Http::response([], 404)]);

        $this->actingAs(User::firstOrFail())->getJson('/admin/settings/whatsapp')->assertJson(['qr' => null, 'message' => 'Connecting to WhatsApp...']);
    }
}
