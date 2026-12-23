<?php

namespace App\Actions\Push;

use App\Models\Push\PushSubscription;
use App\Models\User;

class SavePushSubscription
{
    private const MAX_PER_USER = 10;

    /** An endpoint saved by another user moves to this one: the computer is shared. */
    public function handle(User $user, array $data): void
    {
        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hash($data['endpoint'])],
            [...$data, 'user_id' => $user->id],
        )->touch();

        $extra = PushSubscription::where('user_id', $user->id)
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->pluck('id')->slice(self::MAX_PER_USER);

        PushSubscription::whereIn('id', $extra)->delete();
    }
}
