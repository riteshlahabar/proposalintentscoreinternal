<?php

namespace App\Services\Push;

use App\Models\Push\PushSubscription;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Throwable;

/** Remembers which push subscription belongs to the browser of this session. */
class PushDevice
{
    private const KEY = 'push_endpoint';

    public function __construct(private readonly Session $session)
    {
    }

    /** The endpoint this session saved, if it is still saved for this user. */
    public function endpoint(User $user): ?string
    {
        $endpoint = $this->session->get(self::KEY);

        return $endpoint && $this->query($user, [$endpoint])->exists() ? $endpoint : null;
    }

    public function remember(User $user, string $endpoint): void
    {
        $old = $this->session->get(self::KEY);

        if ($old && $old !== $endpoint) {
            $this->query($user, [$old])->delete();
        }

        $this->session->put(self::KEY, $endpoint);
    }

    /** Stops notifications on this device. $endpoint is what the browser itself reported. */
    public function forget(User $user, ?string $endpoint = null): void
    {
        $this->query($user, array_filter([$endpoint, $this->session->pull(self::KEY)]))->delete();
    }

    /** For logout, which must work even when this fails. */
    public function forgetQuietly(User $user, mixed $endpoint): void
    {
        try {
            $this->forget($user, is_string($endpoint) ? $endpoint : null);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function query(User $user, array $endpoints)
    {
        return PushSubscription::where('user_id', $user->id)
            ->whereIn('endpoint_hash', array_map(PushSubscription::hash(...), array_values($endpoints)));
    }
}
