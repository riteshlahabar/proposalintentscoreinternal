<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\AdminMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::firstOrFail());
    }

    private function role(string $slug): Role
    {
        return Role::where('slug', $slug)->firstOrFail();
    }

    private function import(string $csv)
    {
        return $this->post('/admin/roles/import', ['file' => UploadedFile::fake()->createWithContent('roles.csv', $csv)]);
    }

    public function test_role_is_created_and_edited_and_keeps_its_slug(): void
    {
        $this->get('/admin/roles/create')->assertOk()->assertSee('Smart Links (select all)')->assertSee('Instagram Session')->assertDontSee('value="roles"', false);
        $this->post('/admin/roles', ['name' => 'Front Desk', 'status' => 'active', 'menus' => ['bookings', 'templates'], 'slug' => 'admin'])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/roles');

        $role = $this->role('front_desk');
        $this->assertSame(['bookings', 'templates'], $role->menuKeys());
        $this->get("/admin/roles/{$role->id}/edit")->assertOk()->assertSee('Front Desk');

        $this->put("/admin/roles/{$role->id}", ['name' => 'Reception', 'status' => 'inactive', 'menus' => ['bookings'], 'slug' => 'admin'])->assertSessionHasNoErrors();
        $role->refresh();
        $this->assertSame(['Reception', 'front_desk', 'inactive', ['bookings']], [$role->name, $role->slug, $role->status, $role->menus]);
    }

    public function test_role_fields_are_validated(): void
    {
        $this->post('/admin/roles', [])->assertSessionHasErrors([
            'name' => 'Enter the role name.', 'status' => 'Choose a status.', 'menus' => 'Select at least one menu.',
        ]);
        $this->post('/admin/roles', ['name' => 'X', 'status' => 'active', 'menus' => ['roles']])->assertSessionHasErrors('menus.0');
        foreach (['Admin', 'admin!', 'Salesperson', '***'] as $name) {
            $this->post('/admin/roles', ['name' => $name, 'status' => 'active', 'menus' => ['bookings']])->assertSessionHasErrors('name');
        }
        $this->assertSame(2, Role::count());

        $this->from('/admin/roles/create')->followingRedirects()->post('/admin/roles', ['name' => 'X', 'status' => 'active'])
            ->assertOk()->assertSee('<div class="invalid-feedback d-block">Select at least one menu.</div>', false);
    }

    public function test_admin_role_cannot_be_changed(): void
    {
        $admin = $this->role('admin');

        $this->get("/admin/roles/{$admin->id}/edit")->assertForbidden();
        $this->put("/admin/roles/{$admin->id}", ['name' => 'Boss', 'status' => 'inactive', 'menus' => ['bookings']])->assertForbidden();
        $this->put("/admin/roles/{$admin->id}/status")->assertForbidden();
        $this->delete("/admin/roles/{$admin->id}")->assertForbidden();
        $this->import("name,slug,menus,status\nBoss,admin,bookings,inactive\nAdmin,,bookings,inactive\nBoss,ADMIN,bookings,inactive\n")
            ->assertSessionHas('success', 'Imported 0 roles.');

        $this->assertEquals($admin->getAttributes(), $admin->fresh()->getAttributes());
        $this->assertSame(AdminMenu::keys(), $admin->fresh()->menuKeys());
        $this->assertSame(2, Role::count());
    }

    public function test_role_in_use_is_not_deleted_but_can_be_switched_off(): void
    {
        $role = $this->role('salesperson');
        $user = User::factory()->create(['role' => 'salesperson', 'status' => 'active']);

        $this->delete("/admin/roles/{$role->id}")
            ->assertSessionHasErrors(['role' => 'Salesperson is assigned to users, so it cannot be deleted. Switch it off instead.']);
        $this->assertModelExists($role);

        $this->put("/admin/roles/{$role->id}/status");
        $this->assertSame('inactive', $role->fresh()->status);
        $this->put("/admin/roles/{$role->id}/status");
        $this->assertSame('active', $role->fresh()->status);

        $user->delete();
        $this->delete("/admin/roles/{$role->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($role);
    }

    public function test_role_without_menus_cannot_be_switched_on(): void
    {
        $role = Role::create(['name' => 'Old', 'slug' => 'old', 'menus' => [], 'status' => 'inactive']);

        $this->put("/admin/roles/{$role->id}/status")->assertSessionHasErrors('menus');
        $this->assertSame('inactive', $role->fresh()->status);
    }

    public function test_list_sorts_counts_users_and_pages(): void
    {
        User::factory()->count(3)->create(['role' => 'salesperson', 'status' => 'active']);

        foreach (['name', 'users_count', 'status', 'id;drop'] as $sort) {
            $this->get('/admin/roles?direction=desc&sort='.urlencode($sort))->assertOk();
        }
        $this->get('/admin/roles?sort=users_count&direction=desc')->assertSeeInOrder(['<strong>Salesperson</strong>', '<td>3</td>', '<strong>Admin</strong>'], false);
        $this->get('/admin/roles?sort=name&direction=asc')->assertSeeInOrder(['<strong>Admin</strong>', '<strong>Salesperson</strong>'], false);

        foreach (range(1, 20) as $i) {
            Role::create(['name' => "Role {$i}", 'slug' => "role_{$i}", 'menus' => ['bookings'], 'status' => 'active']);
        }
        $this->get('/admin/roles?page=2')->assertOk()->assertSee('<strong>Salesperson</strong>', false)->assertDontSee('<strong>Admin</strong>', false);
    }

    public function test_import_creates_updates_and_rejects_unknown_menus(): void
    {
        $this->import("name,slug,menus,status\nField Team,,bookings|templates,active\nSalesperson,salesperson,prospects,\nBad,,bookings|roles,active\nEmpty,,,active\nWrong,,bookings,maybe\n")
            ->assertSessionHas('success', 'Imported 2 roles.');
        $this->assertSame(
            ['Bad skipped: Unknown menu: roles.', 'Empty skipped: Select at least one menu.', 'Wrong skipped: Status must be active or inactive.'],
            session('errors')->all()
        );

        $this->assertSame(['bookings', 'templates'], $this->role('field_team')->menuKeys());
        $this->assertSame(['prospects'], $this->role('salesperson')->menuKeys());
        $this->assertSame('active', $this->role('salesperson')->status);
        $this->assertSame(3, Role::count());
    }

    public function test_exported_file_can_be_imported_again(): void
    {
        Role::create(['name' => 'Desk, Front', 'slug' => 'desk', 'menus' => ['bookings', 'templates'], 'status' => 'inactive']);
        $csv = $this->get('/admin/roles-export')->assertOk()->streamedContent();
        Role::where('slug', 'desk')->delete();

        $this->import($csv)->assertSessionHas('success', 'Imported 2 roles.');
        $role = $this->role('desk');
        $this->assertSame(['Desk, Front', 'inactive', ['bookings', 'templates']], [$role->name, $role->status, $role->menuKeys()]);
    }
}
