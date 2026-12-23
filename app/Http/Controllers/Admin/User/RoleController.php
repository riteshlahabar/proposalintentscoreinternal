<?php

namespace App\Http\Controllers\Admin\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\User\RoleRequest;
use App\Models\Role;
use App\Repositories\User\RoleRepository;
use App\Support\AdminMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Roles and their sidebar menus. Admins only: this page is not in any assignable menu. */
class RoleController extends Controller
{
    public function index(Request $request, RoleRepository $roles): View
    {
        $sort = $request->string('sort', 'name')->toString();
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return view('admin.roles.index', [
            'roles' => $roles->paginate($sort, $direction),
            'menus' => AdminMenu::assignable(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => new Role, 'choices' => AdminMenu::choices()]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        Role::create($data + ['slug' => RoleRequest::slugFor($data['name'])]);

        return redirect()->route('admin.roles.index')->with('success', 'Role created.');
    }

    public function edit(Role $role): View
    {
        $this->refuseAdminRole($role);

        return view('admin.roles.form', ['role' => $role, 'choices' => AdminMenu::choices()]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->refuseAdminRole($role);
        $role->update($request->validated());

        return redirect()->route('admin.roles.index')->with('success', 'Role updated.');
    }

    public function updateStatus(Role $role): RedirectResponse
    {
        $this->refuseAdminRole($role);

        if (! $role->isActive() && $role->menuKeys() === []) {
            return back()->withErrors(['menus' => "Edit {$role->name} and select at least one menu before switching it on."]);
        }

        $role->update(['status' => $role->isActive() ? 'inactive' : 'active']);

        return back()->with('success', $role->isActive() ? "{$role->name} is now active." : "{$role->name} is now inactive.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->refuseAdminRole($role);

        if ($role->users()->exists()) {
            return back()->withErrors(['role' => "{$role->name} is assigned to users, so it cannot be deleted. Switch it off instead."]);
        }

        $role->delete();

        return back()->with('success', 'Role deleted.');
    }

    private function refuseAdminRole(Role $role): void
    {
        abort_if($role->isAdmin(), 403, 'The Admin role cannot be changed.');
    }
}
