<?php

namespace App\Support;

/** Reads the client review out of the settings, for the admin form and the client page. */
class ClientReview
{
    public const KEY = 'client_review';

    /** @return array{review: string, client_name: string, designation: ?string, company_name: ?string}|null */
    public static function decode(?string $value): ?array
    {
        $review = json_decode((string) $value, true);

        return filled($review['review'] ?? null) && filled($review['client_name'] ?? null) ? $review : null;
    }

    /** First letter of the client name, for the avatar. */
    public static function initial(array $review): string
    {
        return mb_strtoupper(mb_substr($review['client_name'], 0, 1));
    }

    /** "Designation · Company", or only the part that is present. */
    public static function role(array $review): string
    {
        return implode(' · ', array_filter([$review['designation'] ?? null, $review['company_name'] ?? null], filled(...)));
    }
}
