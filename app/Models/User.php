<?php
namespace App\Models;
use App\Models\Push\PushSubscription;
use App\Support\AdminMenu;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
    use HasFactory, Notifiable;
    protected $fillable=['name','email','password','role','status','phone','photo','last_login_at'];
    protected $hidden=['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','last_login_at'=>'datetime','password'=>'hashed']; }
    public function isAdmin(): bool { return $this->role === Role::ADMIN; }

    public function roleRecord(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** The user's role, read once and kept. Exact match only: MySQL would also match "Admin" to "admin". */
    public function assignedRole(): ?Role
    {
        if ($this->relationLoaded('roleRecord') && $this->roleRecord && $this->roleRecord->slug !== $this->role) {
            $this->unsetRelation('roleRecord');
        }

        return $this->roleRecord?->slug === $this->role ? $this->roleRecord : null;
    }

    public function roleName(): string
    {
        return $this->assignedRole()?->name ?? ucwords(str_replace('_', ' ', (string) $this->role));
    }

    /** Both the account and its role are switched on. */
    public function hasPortalAccess(): bool
    {
        return $this->status === 'active' && ($this->isAdmin() || (bool) $this->assignedRole()?->isActive());
    }

    /** @return list<string> */
    public function menuKeys(): array
    {
        return $this->isAdmin() ? AdminMenu::keys() : ($this->assignedRole()?->menuKeys() ?? []);
    }

    /** Whether the user's menus include this admin route. A route in no menu is for admins only. */
    public function canOpen(?string $route): bool
    {
        return $this->isAdmin()
            || in_array($route, AdminMenu::ALWAYS, true)
            || array_intersect(AdminMenu::keysForRoute($route), $this->menuKeys()) !== [];
    }
}
