<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use App\Support\AdminMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMenuAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function userWith(array $menus, string $status = 'active'): User
    {
        $role = Role::create(['name' => 'Custom', 'slug' => 'custom', 'menus' => $menus, 'status' => $status]);

        return User::factory()->create(['role' => $role->slug, 'status' => 'active']);
    }

    private function createLink(string $name): Prospect
    {
        $this->post('/admin/prospects', ['link_url' => 'https://127.0.0.1', 'essentials_price' => 14999, 'plus_price' => 24999, 'business_name' => $name, 'template_id' => SmartPageTemplate::firstOrFail()->id])
            ->assertSessionHasNoErrors();

        return Prospect::latest('id')->firstOrFail();
    }

    /** Menu labels in the sidebar, in order. */
    private function sidebar(): array
    {
        $html = $this->get('/admin')->assertOk()->getContent();
        preg_match('~<nav class="sidebar-menu">.*?</nav>~s', $html, $nav);
        preg_match_all('~<a class="[^"]*" href="[^"]*"><i class="[^"]*"></i>([^<]+)</a>~', $nav[0], $links);

        return $links[1];
    }

    public function test_every_admin_route_is_in_a_menu_and_every_menu_route_exists(): void
    {
        $names = [];

        foreach (Route::getRoutes() as $route) {
            if ($route->uri() !== 'admin' && ! str_starts_with($route->uri(), 'admin/')) {
                continue;
            }

            $name = $route->getName();
            $names[] = $name;
            $this->assertTrue(
                in_array($name, AdminMenu::ALWAYS, true) || AdminMenu::keysForRoute($name) !== [],
                "Add the route [{$route->uri()}] ({$name}) to App\\Support\\AdminMenu."
            );
            $this->assertContains('auth', $route->gatherMiddleware());
            $this->assertContains('menu', $route->gatherMiddleware());
        }

        foreach (AdminMenu::assignable() as $item) {
            $this->assertSame([], array_diff([$item['route'], ...$item['routes'], ...($item['active'] ?? [])], $names));
        }
    }

    public function test_each_menu_opens_its_own_page_and_no_other(): void
    {
        // One request per menu pair is more than the admin limit of 200 a minute.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $user = $this->userWith([]);

        foreach (AdminMenu::assignable() as $key => $item) {
            Role::where('slug', 'custom')->update(['menus' => json_encode([$key])]);
            $this->actingAs($user->fresh());
            $this->assertSame(['Dashboard', $item['label']], $this->sidebar());

            foreach (AdminMenu::assignable() as $otherKey => $other) {
                $this->get(route($other['route']))->assertStatus($key === $otherKey ? 200 : 403);
            }
            $this->get('/admin/roles')->assertForbidden();
        }
    }

    public function test_unmapped_route_is_refused_to_non_admins(): void
    {
        Route::middleware(['web', 'auth', 'menu'])->get('/admin/not-mapped', fn () => 'ok')->name('admin.not-mapped');

        $this->actingAs($this->userWith(AdminMenu::keys()))->get('/admin/not-mapped')->assertForbidden();
        $this->actingAs(User::firstOrFail())->get('/admin/not-mapped')->assertOk();
    }

    public function test_salesperson_menus_are_unchanged(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'salesperson', 'status' => 'active']));

        $this->assertSame(['Dashboard', 'My Prospects', 'All Smart Links', 'Create Smart Link', 'Client Meetings', 'Smart Templates'], $this->sidebar());
        $this->get('/admin')->assertDontSee('data-group="administration"', false)->assertSee('Search prospects...');

        $prospect = $this->createLink('Own Client');
        foreach (['', '/search?q=Own', '/smart-links', '/bookings', '/prospects', '/prospects/create', "/prospects/{$prospect->id}", "/prospects/{$prospect->id}/edit", "/prospects/{$prospect->id}/page", '/smart-templates'] as $url) {
            $this->get('/admin'.$url)->assertOk();
        }
        $this->put("/admin/prospects/{$prospect->id}/status", ['status' => 'won'])->assertSessionHasNoErrors()->assertRedirect();
        foreach (['/smart-dashboard', '/intent-settings', '/users', '/roles', '/settings', '/settings/whatsapp', '/instagram-settings'] as $url) {
            $this->get('/admin'.$url)->assertForbidden();
        }
        $this->delete("/admin/prospects/{$prospect->id}")->assertRedirect('/admin/smart-links');
    }

    public function test_admin_sees_every_menu_in_the_old_order_with_roles_beside_sales_team(): void
    {
        $this->actingAs(User::firstOrFail());

        $this->assertSame([
            'Dashboard', 'My Prospects', 'All Smart Links', 'Create Smart Link', 'Client Meetings', 'Smart Templates',
            'Smart Links Overview', 'Intent Scoring', 'Sales Team', 'Roles', 'Company Settings', 'WhatsApp Scan QR',
            'Why Choose Us Page', 'Client Review', 'Booking Slots', 'Instagram Session',
        ], $this->sidebar());
        $this->get('/admin/search?q=zz')->assertDontSee('<a class="active"', false);
        $this->get('/admin/roles')->assertSee('<a class="active" href="'.route('admin.roles.index').'">', false);
    }

    public function test_create_only_user_gets_the_link_without_a_403(): void
    {
        $this->actingAs($this->userWith(['create-smart-link']));

        $this->get('/admin/prospects/create')->assertOk()->assertDontSee('>Back<', false)->assertDontSee('Search prospects...');
        $prospect = $this->createLink('Create Only');
        $this->get('/admin/prospects/create')->assertSee($prospect->smartLink->publicUrl());
        $this->assertSame(auth()->id(), $prospect->salesperson_id);
        $this->get('/admin/search?q=Create')->assertForbidden();
        $this->delete("/admin/prospects/{$prospect->id}")->assertForbidden();
    }

    public function test_pages_do_not_link_to_menus_the_user_lacks(): void
    {
        $this->actingAs($user = $this->userWith(['smart-links', 'overview', 'create-smart-link']));
        $prospect = $this->createLink('Hot Client');
        $prospect->intentScore()->updateOrCreate([], ['score' => 90, 'intent_level' => 'HIGH INTENT', 'alert_seen' => false]);
        Role::where('slug', 'custom')->update(['menus' => json_encode(['smart-links', 'overview'])]);
        $this->actingAs($user->fresh());

        foreach (['/admin', '/admin/smart-links', '/admin/smart-dashboard'] as $url) {
            $this->get($url)->assertOk()->assertSee('Hot Client')
                ->assertDontSee(route('admin.prospects.create'))
                ->assertDontSee('href="'.route('admin.prospects.show', $prospect).'"', false);
        }
        $this->delete("/admin/prospects/{$prospect->id}")->assertRedirect('/admin/smart-links');
    }

    public function test_overview_shows_a_non_admin_only_their_own_records(): void
    {
        $this->actingAs(User::firstOrFail());
        $other = $this->createLink('Admin Client');
        $other->intentScore()->updateOrCreate([], ['score' => 90, 'intent_level' => 'HIGH INTENT']);
        $this->get('/admin/smart-dashboard')->assertOk()->assertSee('Admin Client');

        $this->actingAs($this->userWith(['overview']));
        $this->get('/admin/smart-dashboard')->assertOk()->assertDontSee('Admin Client')->assertDontSee('Administrator');
    }

    public function test_settings_requests_follow_the_menu(): void
    {
        $this->actingAs($this->userWith(['client-review']));

        $this->put('/admin/settings/client-review', ['review' => 'Great', 'client_name' => 'Asha'])->assertSessionHasNoErrors()->assertRedirect();
        $this->put('/admin/settings/why-choose-us', [])->assertForbidden();
    }

    public function test_inactive_role_blocks_login_and_open_sessions(): void
    {
        $user = $this->userWith(['prospects'], 'inactive');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/admin')->assertForbidden();

        Role::where('slug', 'custom')->update(['status' => 'active']);
        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_with_an_unknown_role_is_refused(): void
    {
        $user = User::factory()->create(['role' => 'ghost', 'status' => 'active']);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_role_is_read_once_per_request(): void
    {
        $this->actingAs($this->userWith(AdminMenu::keys())->fresh());
        DB::enableQueryLog();
        $this->get('/admin')->assertOk();

        $this->assertCount(1, array_filter(DB::getQueryLog(), fn (array $query) => preg_match('~from .roles.~', $query['query']) === 1));
    }

    public function test_migration_keeps_other_existing_roles_switched_off(): void
    {
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $migration = require database_path('migrations/2026_12_23_000500_create_roles_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame(['admin', 'salesperson', 'super_admin'], Role::orderBy('id')->pluck('slug')->all());
        $role = Role::firstWhere('slug', 'super_admin');
        $this->assertSame(['Super Admin', 'inactive', []], [$role->name, $role->status, $role->menuKeys()]);
    }
}
