<?php

namespace App\Rules;

use Closure;
use finfo;
use Illuminate\Contracts\Validation\ValidationRule;

/** An HTML page sent as text, with the same limits as the upload in the admin form. */
class HtmlPage implements ValidationRule
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The HTML page must be text.');

            return;
        }

        if (strlen($value) > self::MAX_BYTES) {
            $fail('The HTML page must be 5 MB or smaller.');

            return;
        }

        $type = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($value);

        if (! str_starts_with($type, 'text/') && $type !== 'application/xhtml+xml') {
            $fail('This does not look like an HTML page.');
        }
    }
}
