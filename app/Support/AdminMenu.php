<?php

namespace App\Support;

use App\Models\User;

/**
 * The single list of admin menus. The sidebar, the role form and the EnsureMenuAccess
 * middleware all read it. A route that is in no menu is open to admins only, so every
 * new admin route must be added here.
 */
class AdminMenu
{
    /** Open to every signed-in user whose account and role are active. */
    public const ALWAYS = ['admin.dashboard', 'admin.logout', 'admin.push.store', 'admin.push.destroy'];

    public const GROUPS = ['smart-links' => 'Smart Links', 'administration' => 'Administration'];

    public const SUBMENUS = [
        'smart-link' => ['label' => 'Smart Link', 'icon' => 'ri-links-line'],
        'settings' => ['label' => 'Settings', 'icon' => 'ri-settings-3-line'],
    ];

    /**
     * In sidebar order. 'route' is the link and 'routes' is everything the menu opens.
     * 'active' lists the routes that highlight it, when that differs from 'routes'.
     * 'admin_only' menus cannot be given to a role.
     */
    private const ITEMS = [
        'prospects' => [
            'group' => 'smart-links', 'label' => 'My Prospects', 'icon' => 'ri-user-search-line',
            'route' => 'admin.prospects.index',
            'routes' => ['admin.prospects.index', 'admin.prospects.show', 'admin.prospects.status', 'admin.prospects.regenerate', 'admin.prospects.destroy', 'admin.search'],
            'active' => ['admin.prospects.index', 'admin.prospects.show'],
        ],
        'smart-links' => [
            'group' => 'smart-links', 'sub' => 'smart-link', 'label' => 'All Smart Links', 'icon' => 'ri-list-check-2',
            'route' => 'admin.smart-links.index',
            // Delete is here too because its only button is on this page.
            'routes' => ['admin.smart-links.index', 'admin.prospects.edit', 'admin.prospects.update', 'admin.prospects.destroy', 'admin.prospects.page.edit', 'admin.prospects.page.update'],
        ],
        'create-smart-link' => [
            'group' => 'smart-links', 'sub' => 'smart-link', 'label' => 'Create Smart Link', 'icon' => 'ri-add-circle-line',
            'route' => 'admin.prospects.create',
            'routes' => ['admin.prospects.create', 'admin.prospects.store'],
        ],
        'bookings' => [
            'group' => 'smart-links', 'sub' => 'smart-link', 'label' => 'Client Meetings', 'icon' => 'ri-calendar-check-line',
            'route' => 'admin.bookings.index',
            'routes' => ['admin.bookings.index'],
        ],
        'templates' => [
            'group' => 'smart-links', 'label' => 'Smart Templates', 'icon' => 'ri-layout-grid-line',
            'route' => 'admin.templates.index',
            'routes' => ['admin.templates.index', 'admin.templates.preview'],
        ],
        'overview' => [
            'group' => 'smart-links', 'label' => 'Smart Links Overview', 'icon' => 'ri-bar-chart-box-line',
            'route' => 'admin.smart.dashboard',
            'routes' => ['admin.smart.dashboard'],
        ],
        'intent-scoring' => [
            'group' => 'smart-links', 'label' => 'Intent Scoring', 'icon' => 'ri-speed-line',
            'route' => 'admin.intent.settings',
            'routes' => ['admin.intent.settings', 'admin.intent.settings.update'],
        ],
        'users' => [
            'group' => 'administration', 'label' => 'Sales Team', 'icon' => 'ri-team-line',
            'route' => 'admin.users.index',
            'routes' => ['admin.users.index', 'admin.users.create', 'admin.users.store', 'admin.users.edit', 'admin.users.update', 'admin.users.destroy', 'admin.users.import', 'admin.users.export'],
        ],
        'roles' => [
            'group' => 'administration', 'label' => 'Roles', 'icon' => 'ri-shield-user-line', 'admin_only' => true,
            'route' => 'admin.roles.index',
            'routes' => ['admin.roles.index', 'admin.roles.create', 'admin.roles.store', 'admin.roles.edit', 'admin.roles.update', 'admin.roles.destroy', 'admin.roles.status', 'admin.roles.import', 'admin.roles.export'],
        ],
        'company-settings' => [
            'group' => 'administration', 'sub' => 'settings', 'label' => 'Company Settings', 'icon' => 'ri-building-line',
            'route' => 'admin.settings.index',
            'routes' => ['admin.settings.index', 'admin.settings.update'],
        ],
        'whatsapp' => [
            'group' => 'administration', 'sub' => 'settings', 'label' => 'WhatsApp Scan QR', 'icon' => 'ri-qr-code-line',
            'route' => 'admin.settings.whatsapp',
            'routes' => ['admin.settings.whatsapp', 'admin.settings.whatsapp.update', 'admin.whatsapp.connection', 'admin.whatsapp.restart', 'admin.whatsapp.logout'],
        ],
        // Switched off for now. To bring it back, uncomment this and its two routes in routes/web.php.
        // 'why-choose-us' => [
        //     'group' => 'administration', 'sub' => 'settings', 'label' => 'Why Choose Us Page', 'icon' => 'ri-award-line',
        //     'route' => 'admin.settings.why-choose-us',
        //     'routes' => ['admin.settings.why-choose-us', 'admin.settings.why-choose-us.update'],
        // ],
        'client-review' => [
            'group' => 'administration', 'sub' => 'settings', 'label' => 'Client Review', 'icon' => 'ri-chat-quote-line',
            'route' => 'admin.settings.client-review',
            'routes' => ['admin.settings.client-review', 'admin.settings.client-review.update'],
        ],
        'booking-slots' => [
            'group' => 'administration', 'sub' => 'settings', 'label' => 'Booking Slots', 'icon' => 'ri-calendar-2-line',
            'route' => 'admin.settings.booking-slots',
            'routes' => ['admin.settings.booking-slots', 'admin.settings.booking-slots.update'],
        ],
        // Switched off for now. To bring it back, uncomment this and its two routes in routes/web.php.
        // 'instagram' => [
        //     'group' => 'administration', 'label' => 'Instagram Session', 'icon' => 'ri-instagram-line',
        //     'route' => 'admin.instagram.settings',
        //     'routes' => ['admin.instagram.settings', 'admin.instagram.settings.update'],
        // ],
    ];

    /** Menus that can be ticked for a role: key => item. */
    public static function assignable(): array
    {
        return array_filter(self::ITEMS, fn (array $item) => empty($item['admin_only']));
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::assignable());
    }

    /** @return list<string> the menus that open this route; empty for an unknown route */
    public static function keysForRoute(?string $route): array
    {
        return array_keys(array_filter(self::ITEMS, fn (array $item) => in_array($route, $item['routes'], true)));
    }

    /** Role form: group label => [menu key => label]. */
    public static function choices(): array
    {
        $choices = [];

        foreach (self::assignable() as $key => $item) {
            $choices[self::GROUPS[$item['group']]][$key] = $item['label'];
        }

        return $choices;
    }

    /**
     * What this user sees in the sidebar: group key => blocks, each block being the
     * submenu key ('' for plain links) and its items. Empty groups are left out.
     */
    public static function sidebar(User $user): array
    {
        $sidebar = [];

        foreach (self::ITEMS as $item) {
            if (! $user->canOpen($item['route'])) {
                continue;
            }

            $blocks = &$sidebar[$item['group']];
            $sub = $item['sub'] ?? '';
            $last = count($blocks ?? []) - 1;

            if ($last >= 0 && $blocks[$last]['sub'] === $sub) {
                $blocks[$last]['items'][] = $item;
            } else {
                $blocks[] = ['sub' => $sub, 'items' => [$item]];
            }

            unset($blocks);
        }

        return $sidebar;
    }
}
