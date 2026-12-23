<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** What a non-admin with the Sales Team menu can and cannot do to users. */
class UserRoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::firstOrFail();

        foreach (['manager' => ['users', 'bookings'], 'desk' => ['bookings'], 'settings' => ['bookings', 'company-settings']] as $slug => $menus) {
            Role::create(['name' => ucfirst($slug), 'slug' => $slug, 'menus' => $menus, 'status' => 'active']);
        }
        Role::create(['name' => 'Closed', 'slug' => 'closed', 'menus' => ['bookings'], 'status' => 'inactive']);
        $this->manager = $this->user('manager');
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'active']);
    }

    private function form(User|array $user, array $changes = []): array
    {
        $user = $user instanceof User ? $user->only('name', 'email', 'role', 'status') : $user;

        return $changes + $user;
    }

    private function import(string $rows): void
    {
        $this->post('/admin/users/import', ['file' => UploadedFile::fake()->createWithContent('users.csv', "name,email,phone,role,status\n".$rows)])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_picks_from_active_roles_by_name(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/users/create')->assertOk()->assertSee('<option value="desk" >Desk</option>', false)->assertDontSee('value="closed"', false);

        $new = ['name' => 'New', 'email' => 'new@example.com', 'status' => 'active', 'password' => 'secret-123'];
        $this->post('/admin/users', $new + ['role' => 'closed'])->assertSessionHasErrors('role');
        $this->post('/admin/users', $new + ['role' => 'desk'])->assertSessionHasNoErrors();
        $this->assertSame('desk', User::firstWhere('email', 'new@example.com')->role);

        // The current role stays selectable after it is switched off.
        $closed = $this->user('closed');
        $this->get("/admin/users/{$closed->id}/edit")->assertOk()->assertSee('Closed (inactive)');
        $this->put("/admin/users/{$closed->id}", $this->form($closed, ['name' => 'Renamed']))->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $closed->fresh()->name);
    }

    public function test_manager_can_only_give_roles_within_own_menus(): void
    {
        $this->actingAs($this->manager);
        $this->get('/admin/users/create')->assertOk()->assertSee('value="desk"', false)
            ->assertDontSee('value="admin"', false)->assertDontSee('value="settings"', false)->assertDontSee('value="salesperson"', false);

        $new = ['name' => 'New', 'email' => 'new@example.com', 'status' => 'active', 'password' => 'secret-123'];
        foreach (['admin', 'Admin', 'settings', 'salesperson', 'closed', ['admin']] as $role) {
            $this->post('/admin/users', $new + ['role' => $role])->assertSessionHasErrors('role');
        }
        $this->assertNull(User::firstWhere('email', 'new@example.com'));
        $this->post('/admin/users', $new + ['role' => 'desk'])->assertSessionHasNoErrors();

        $desk = $this->user('desk');
        foreach (['admin', 'settings'] as $role) {
            $this->put("/admin/users/{$desk->id}", $this->form($desk, ['role' => $role]))->assertSessionHasErrors('role');
        }
        $this->assertSame('desk', $desk->fresh()->role);
        $this->delete("/admin/users/{$desk->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($desk);
    }

    public function test_manager_cannot_reach_an_admin_or_a_user_with_more_menus(): void
    {
        $this->actingAs($this->manager);
        $list = $this->get('/admin/users')->assertOk();

        foreach ([$this->admin, $this->user('settings'), $this->user('salesperson')] as $target) {
            $url = "/admin/users/{$target->id}";
            $list->assertDontSee($url.'/edit');
            $this->get($url.'/edit')->assertForbidden();
            $this->put($url, $this->form($target, ['password' => 'hacked-123', 'role' => 'desk']))->assertForbidden();
            $this->delete($url)->assertForbidden();
            $this->assertSame($target->role, $target->fresh()->role);
            $this->assertSame($target->password, $target->fresh()->password);
        }
    }

    public function test_manager_can_edit_own_details_but_not_own_role(): void
    {
        $this->actingAs($this->manager);
        $url = "/admin/users/{$this->manager->id}";

        foreach (['admin', 'desk'] as $role) {
            $this->put($url, $this->form($this->manager, ['role' => $role]))->assertSessionHasErrors('role');
        }
        $this->import("Me,{$this->manager->email},,desk,active\n");
        $this->assertSame('manager', $this->manager->fresh()->role);

        $this->put($url, $this->form($this->manager, ['name' => 'My Name']))->assertSessionHasNoErrors();
        $this->assertSame('My Name', $this->manager->fresh()->name);
        $this->get('/admin/roles')->assertForbidden();
        $this->post('/admin/roles', ['name' => 'X', 'status' => 'active', 'menus' => ['users']])->assertForbidden();
    }

    public function test_manager_import_cannot_escalate(): void
    {
        $this->actingAs($this->manager);
        $settings = $this->user('settings');
        $desk = $this->user('desk');

        $this->import(
            "Taken,{$this->admin->email},,desk,inactive\n"
            ."Taken,{$settings->email},,desk,inactive\n"
            ."Desk,{$desk->email},,admin,active\n"
            ."Boss,boss@example.com,,admin,active\n"
            ."Fine,fine@example.com,,desk,active\n"
        );

        $this->assertSame(['Administrator', 'admin', 'active'], array_values($this->admin->fresh()->only('name', 'role', 'status')));
        $this->assertSame(['settings', 'active'], array_values($settings->fresh()->only('role', 'status')));
        $this->assertSame('desk', $desk->fresh()->role);
        $this->assertNull(User::firstWhere('email', 'boss@example.com'));
        $this->assertSame(['desk', 'inactive'], array_values(User::firstWhere('email', 'fine@example.com')->only('role', 'status')));
    }

    public function test_admin_import_and_export_use_slugs(): void
    {
        $this->actingAs($this->admin);
        $desk = $this->user('desk');
        $this->import("A,a@example.com,,desk,active\nB,b@example.com,,unknown,active\nDesk,{$desk->email},,manager,active\n");

        $this->assertSame('desk', User::firstWhere('email', 'a@example.com')->role);
        $this->assertSame('salesperson', User::firstWhere('email', 'b@example.com')->role);
        $this->assertSame('manager', $desk->fresh()->role);
        $this->assertStringContainsString('a@example.com,,desk,inactive', $this->get('/admin/users-export')->streamedContent());
    }
}
