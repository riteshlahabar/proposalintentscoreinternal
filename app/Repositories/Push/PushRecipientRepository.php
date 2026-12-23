<?php

namespace App\Repositories\Push;

use App\Models\Role;
use App\Models\SmartLink\Prospect;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class PushRecipientRepository
{
    /**
     * The prospect's salesperson and all admins, each once, with their devices. Access is
     * checked now, not when the device was added, because roles and owners change.
     *
     * @return Collection<int, User>
     */
    public function forProspect(Prospect $prospect): Collection
    {
        return User::with(['roleRecord', 'pushSubscriptions'])
            ->whereHas('pushSubscriptions')
            ->where(fn ($query) => $query->where('role', Role::ADMIN)->orWhere('id', $prospect->salesperson_id))
            ->get()
            ->filter(fn (User $user) => $user->hasPortalAccess() && Gate::forUser($user)->allows('view', $prospect))
            ->values();
    }
}
