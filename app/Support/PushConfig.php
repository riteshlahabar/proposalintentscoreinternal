<?php

namespace App\Support;

/** Browser notification keys from .env. Without all three the feature is off. */
class PushConfig
{
    public static function ready(): bool
    {
        return count(array_filter(self::vapid(), 'filled')) === 3;
    }

    /** @return array{subject: ?string, publicKey: ?string, privateKey: ?string} */
    public static function vapid(): array
    {
        return [
            'subject' => config('services.web_push.subject'),
            'publicKey' => config('services.web_push.public_key'),
            'privateKey' => config('services.web_push.private_key'),
        ];
    }
}
