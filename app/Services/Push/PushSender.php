<?php

namespace App\Services\Push;

use App\Models\Push\PushSubscription;

interface PushSender
{
    /**
     * @param  array{title: string, body: string, url: string, tag: string}  $message
     * @return bool false when the push service says this subscription no longer exists
     *
     * @throws \Throwable when it could not be sent for any other reason
     */
    public function send(PushSubscription $subscription, array $message): bool;
}
