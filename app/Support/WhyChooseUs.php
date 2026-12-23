<?php

namespace App\Support;

/** Reads the Why Choose Us page out of the settings, for the admin form, public page and footer link. */
class WhyChooseUs
{
    public const PAGE_KEY = 'why_choose_us_page';

    public const LINK_KEY = 'why_choose_us_url';

    public const POINTS = 6;

    /** @return array{heading: string, intro: string, points: list<array{title: string, text: string}>}|null */
    public static function decode(?string $value): ?array
    {
        $page = json_decode((string) $value, true);

        return filled($page['heading'] ?? null) ? $page : null;
    }

    /** The written page wins; the link is used only when no page is written. Null hides the footer entry. */
    public static function url(iterable $settings): ?string
    {
        $settings = collect($settings);

        return self::decode($settings->get(self::PAGE_KEY))
            ? route('why-choose-us')
            : ($settings->get(self::LINK_KEY) ?: null);
    }
}
