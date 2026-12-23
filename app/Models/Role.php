<?php

namespace App\Models;

use App\Support\AdminMenu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A set of sidebar menus. users.role holds the slug, which never changes once created. */
class Role extends Model
{
    public const ADMIN = 'admin';

    protected $fillable = ['name', 'slug', 'menus', 'status'];

    protected $casts = ['menus' => 'array'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public function isAdmin(): bool
    {
        return $this->slug === self::ADMIN;
    }

    public function isActive(): bool
    {
        return $this->isAdmin() || $this->status === 'active';
    }

    /** @return list<string> */
    public function menuKeys(): array
    {
        return $this->isAdmin()
            ? AdminMenu::keys()
            : array_values(array_intersect(AdminMenu::keys(), $this->menus ?? []));
    }
}
