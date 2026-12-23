<?php

namespace App\Rules;

use App\Support\BookingMessages;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/** One WhatsApp number, or several separated by commas. */
class WhatsAppNumbers implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (BookingMessages::split(is_string($value) ? $value : '-') as $number) {
            $digits = strlen(preg_replace('/\D/', '', $number));

            if (! preg_match('/^\+?[0-9 -]+$/', $number) || $digits < 10 || $digits > 15) {
                $fail(Str::limit($number, 30).' is not a valid WhatsApp number. Enter it with country code.');

                return;
            }
        }
    }
}
