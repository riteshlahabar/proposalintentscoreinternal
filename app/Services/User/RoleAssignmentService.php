<?php

namespace App\Services\User;

use App\Models\Role;
use App\Models\User;
use App\Repositories\User\RoleRepository;
use Illuminate\Support\Collection;

/**
 * Who may manage which user and give which role. A non-admin with the Sales Team menu
 * can never reach an admin, their own role, or a role with menus they do not have.
 */
class RoleAssignmentService
{
    public function __construct(private readonly RoleRepository $roles)
    {
    }

    public function canManage(User $actor, User $target): bool
    {
        if ($actor->isAdmin() || $target->is($actor)) {
            return true;
        }

        $role = $target->assignedRole();

        return $role !== null && $this->covers($actor, $role);
    }

    /**
     * Roles the actor may choose for this user. The user's current role is always kept,
     * even when inactive; check canManage() first for an existing user.
     *
     * @return Collection<int, Role>
     */
    public function assignableRoles(User $actor, ?User $target = null): Collection
    {
        $target = $target?->exists ? $target : null;
        $ownAccount = $target !== null && ! $actor->isAdmin() && $target->is($actor);

        return $this->roles->all()
            ->filter(fn (Role $role) => $role->slug === $target?->role
                || (! $ownAccount && $role->isActive() && ($actor->isAdmin() || $this->covers($actor, $role))))
            ->values();
    }

    private function covers(User $actor, Role $role): bool
    {
        return ! $role->isAdmin() && array_diff($role->menuKeys(), $actor->menuKeys()) === [];
    }
}
