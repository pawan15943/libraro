<?php

namespace App\Support;

/**
 * Presentation-only helpers for the admin sidebar (layouts/admin).
 *
 * The `menus` table stores Font Awesome classes (often a generic "fa fa-cog"),
 * so the new UI picks a Lucide icon and a sidebar group from the menu's route
 * name instead. Nothing here changes which menus a user can see — that stays
 * with the permission checks in partials/admin/sidebar.blade.php.
 */
class AdminMenuUi
{
    /** route name => Lucide icon */
    private const ROUTE_ICONS = [
        'home'                      => 'layout-dashboard',
        'library'                   => 'building-2',
        'expired.learner.report'    => 'credit-card',
        'subscription.master'       => 'credit-card',
        'admin.subscriptions'       => 'credit-card',
        'blogs'                     => 'pen-line',
        'page'                      => 'globe',
        'admin.notifications.index' => 'bell',
        'admin.users'               => 'users',
        'admin.roles'               => 'shield',
        'admin-permissions'         => 'key-round',
        'crm.queue'                 => 'headset',
        'crm.dashboard'             => 'chart-pie',
        'admin.limo.questions'      => 'sparkles',
        'permissions'               => 'key-round',
        'videos.index'              => 'video',
        'demo'                      => 'calendar-clock',
        'inquiry'                   => 'message-square',
        'admin.masters'             => 'boxes',
        'admin.app.settings'        => 'smartphone',
        'admin.app.banners'         => 'image',
        'admin.app.festivals'       => 'party-popper',
        'crm.leads.index'           => 'list-checks',
        'crm.reminders.index'       => 'calendar-clock',
        'crm.calls.index'           => 'phone-call',
        'crm.import'                => 'upload',
        'crm.settings.index'        => 'settings',
        'admin.masters.howto'       => 'circle-help',
        'feature.create'            => 'star',
    ];

    /** Font Awesome name fragment => Lucide icon (fallback when the route is unknown) */
    private const FA_ICONS = [
        'gauge' => 'gauge', 'tachometer' => 'gauge', 'home' => 'house', 'house' => 'house',
        'building' => 'building-2', 'landmark' => 'landmark', 'book' => 'book-open',
        'users-gear' => 'user-cog', 'user-gear' => 'user-cog', 'users' => 'users', 'user' => 'user',
        'shield' => 'shield', 'key' => 'key-round', 'lock' => 'lock',
        'bell' => 'bell', 'envelope' => 'mail', 'comment' => 'message-square',
        'headset' => 'headset', 'phone' => 'phone',
        'globe' => 'globe', 'blog' => 'pen-line', 'newspaper' => 'newspaper', 'file' => 'file-text',
        'video' => 'video', 'image' => 'image', 'upload' => 'upload',
        'chart' => 'chart-column', 'credit-card' => 'credit-card', 'wallet' => 'wallet',
        'rupee' => 'indian-rupee', 'receipt' => 'receipt', 'calendar' => 'calendar',
        'list' => 'list', 'cube' => 'package', 'box' => 'package', 'layer' => 'layers',
        'bullhorn' => 'megaphone', 'star' => 'star', 'cog' => 'settings', 'gear' => 'settings',
        'plus' => 'plus',
    ];

    /** sidebar groups, in display order: label => route names */
    private const GROUPS = [
        'Overview'       => ['home'],
        'Business'       => ['library', 'admin.subscriptions', 'expired.learner.report', 'crm.queue'],
        'Content'        => ['page', 'blogs', 'admin.app.settings', 'admin.notifications.index', 'admin.limo.questions'],
        'Administration' => ['admin.users', 'admin.masters'],
    ];

    /** inner pages (add / edit / detail) that should highlight their parent menu entry */
    private const ACTIVE_ALIASES = [
        'add-page'     => 'page',
        'page.edit'    => 'page',
        'add-blog'     => 'blogs',
        'blog.edit'    => 'blogs',
        'feature.edit' => 'feature.create',
        'demo.list'    => 'demo',
        'inquery.list' => 'inquiry',
        // library module: hub, branches and branch set-up pages belong to "Libraries"
        'library.show'              => 'library',
        'library.branches'          => 'library',
        'library.create'            => 'library',
        'library.payment'           => 'library',
        'library.branch.create'     => 'library',
        'library.branch.edit'       => 'library',
        'library.branch.plans'      => 'library',
        'library.branch.plantypes'  => 'library',
        'library.branch.prices'     => 'library',
        'library.branch.seatHour'   => 'library',
        // subscription module
        'admin.subscriptions'          => 'subscription.master',
        'admin.subscriptions.create'   => 'subscription.master',
        'subscriptions.edit'           => 'subscription.master',
        'subscriptions.edit.legacy'    => 'subscription.master',
        'permissions.create'           => 'permissions',
        'permissions.edit'             => 'permissions',
        'permission-categories.index'  => 'permissions',
        'permission-categories.create' => 'permissions',
        'permission-categories.edit'   => 'permissions',
        // App Management
        'create.notification'          => 'admin.notifications.index',
        'notifications.edit'           => 'admin.notifications.index',
        // Calling CRM: one lead belongs to "All Leads"
        'crm.leads.create' => 'crm.leads.index',
        'crm.leads.show'   => 'crm.leads.index',
        'crm.leads.edit'   => 'crm.leads.index',
        // User Management
        'admin.users.create'       => 'admin.users',
        'admin.users.edit'         => 'admin.users',
        'admin.roles.create'       => 'admin.roles',
        'admin.roles.edit'         => 'admin.roles',
        'admin-permissions.create' => 'admin-permissions',
        'admin-permissions.edit'   => 'admin-permissions',
    ];

    /** route name used for the sidebar / dock active state (display only) */
    public static function activeRoute(?string $route): ?string
    {
        return self::ACTIVE_ALIASES[$route] ?? $route;
    }

    public static function icon(?string $route, ?string $fa): string
    {
        if ($route && isset(self::ROUTE_ICONS[$route])) {
            return self::ROUTE_ICONS[$route];
        }
        $fa = strtolower((string) $fa);
        foreach (self::FA_ICONS as $needle => $icon) {
            if ($fa !== '' && str_contains($fa, $needle)) {
                return $icon;
            }
        }

        return 'circle-dot';
    }

    public static function group(?string $route): string
    {
        foreach (self::GROUPS as $label => $routes) {
            if (in_array($route, $routes, true)) {
                return $label;
            }
        }

        return 'More';
    }

    /** @return string[] group labels in display order */
    public static function groupOrder(): array
    {
        return array_merge(array_keys(self::GROUPS), ['More']);
    }
}
