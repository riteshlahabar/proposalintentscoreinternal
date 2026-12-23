<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The server later sends requests to this address, so only the real browser push
 * services are accepted: https, default port, no user name or password.
 */
class PushEndpoint implements ValidationRule
{
    private const HOSTS = [
        'fcm\.googleapis\.com',                       // Chrome, Edge on Android, Opera, Samsung
        '([a-z0-9-]+\.)*push\.services\.mozilla\.com', // Firefox
        '([a-z0-9-]+\.)*push\.apple\.com',             // Safari, iPhone
        '([a-z0-9-]+\.)+notify\.windows\.com',         // Edge on Windows
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('~^https://('.implode('|', self::HOSTS).')/[a-z0-9._\~:/?&=%+-]+$~iD', $value)) {
            $fail('This browser\'s notification service is not supported.');
        }
    }
}
