<?php

namespace App\Repositories\User;

use App\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RoleRepository
{
    private const SORTABLE = ['name', 'users_count', 'status'];

    public function paginate(string $sort, string $direction): LengthAwarePaginator
    {
        return Role::withCount('users')
            ->orderBy(in_array($sort, self::SORTABLE, true) ? $sort : 'name', $direction === 'desc' ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();
    }

    /** @return Collection<int, Role> */
    public function all(): Collection
    {
        return Role::orderBy('name')->get();
    }

    public function find(string $slug, string $name): ?Role
    {
        return $slug !== '' ? Role::firstWhere('slug', $slug) : Role::firstWhere('name', $name);
    }
}
