<?php

namespace Tests\Feature;

use App\Models\Push\PushSubscription;
use App\Services\Push\PushSender;
use RuntimeException;

/** Records what would be sent, so no test calls a real push service. */
class FakePushSender implements PushSender
{
    /** @var list<array{int, array}> user id and message */
    public array $sent = [];

    public ?string $expired = null;

    public ?string $failing = null;

    public function send(PushSubscription $subscription, array $message): bool
    {
        if ($subscription->endpoint === $this->failing) {
            throw new RuntimeException('push service is down');
        }

        $this->sent[] = [$subscription->user_id, $message];

        return $subscription->endpoint !== $this->expired;
    }

    public function userIds(): array
    {
        return array_column($this->sent, 0);
    }
}
