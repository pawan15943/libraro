<?php

namespace App\Support;

/**
 * Admin panel (web guard) permissions that are not a menu of their own.
 *
 * A menu's permission (menus.has_permissions) opens its page. The actions below are what a person
 * may do on that page; each one needs its menu's permission. The routes check the same names
 * (routes/web.php), so this list, the routes and the permissions table must stay together.
 */
class AdminPermissions
{
    /** menu permission => [action permission => label on the user / role form] */
    public const ACTIONS = [
        'manage-libraries' => [
            'add-libraries' => 'Add library',
            'edit-libraries' => 'Edit basic info and verification',
            'change-library-status' => 'Change status and plan',
            'manage-library-payments' => 'Record and edit payments',
            'send-library-reminders' => 'Send renewal reminder',
            'add-branches' => 'Add branch',
            'edit-branches' => 'Edit branch, seats, hours and floors',
            'manage-branch-plans' => 'Edit plans, shifts and prices',
            'delete-branches' => 'Delete branch',
            'delete-libraries' => 'Delete and restore library',
        ],
        'view-subscriptions' => [
            'add-subscriptions' => 'Add plan',
            'edit-subscriptions' => 'Edit plan, switch on or off',
            'delete-subscriptions' => 'Delete plan',
        ],
        'manage-permissions' => [
            'add-plan-permissions' => 'Add',
            'edit-plan-permissions' => 'Edit',
            'delete-plan-permissions' => 'Delete',
        ],
        'crm-view-leads' => [
            'crm-view-all-leads' => 'See all leads (not only assigned ones)',
            'crm-create-leads' => 'Add leads',
            'crm-edit-leads' => 'Edit leads and change stage',
            'crm-delete-leads' => 'Delete leads',
            'crm-assign-leads' => 'Assign leads to agents',
            'crm-export-leads' => 'Export leads',
            'crm-log-calls' => 'Log calls',
            'crm-send-messages' => 'Send WhatsApp / SMS',
            'crm-manage-reminders' => 'Add and close follow-ups',
        ],
        'manage-website-pages' => ['add-pages' => 'Add', 'edit-pages' => 'Edit', 'delete-pages' => 'Delete'],
        'manage-blogs' => ['add-blogs' => 'Add', 'edit-blogs' => 'Edit', 'delete-blogs' => 'Delete'],
        'manage-app' => ['edit-app-settings' => 'Change settings and sample files'],
        'manage-app-banners' => ['add-banners' => 'Add', 'edit-banners' => 'Edit, show or hide', 'delete-banners' => 'Delete'],
        'manage-notifications' => ['send-notifications' => 'Send', 'edit-notifications' => 'Edit', 'delete-notifications' => 'Delete'],
        'view-users' => ['add-users' => 'Add', 'edit-users' => 'Edit, activate or deactivate', 'delete-users' => 'Delete'],
        'view-roles' => ['add-roles' => 'Add', 'edit-roles' => 'Edit', 'delete-roles' => 'Delete'],
        'view-permissions' => ['add-admin-permissions' => 'Add', 'edit-admin-permissions' => 'Edit', 'delete-admin-permissions' => 'Delete'],
        'manage-masters' => ['add-states-cities' => 'Add', 'edit-states-cities' => 'Edit, mark inactive', 'delete-states-cities' => 'Delete'],
        'manage-how-to-use' => ['add-help-topics' => 'Add', 'edit-help-topics' => 'Edit', 'delete-help-topics' => 'Delete'],
        'manage-festivals' => ['add-festivals' => 'Add and copy year', 'edit-festivals' => 'Edit', 'delete-festivals' => 'Delete'],
        'manage-videos' => ['add-videos' => 'Add', 'delete-videos' => 'Delete'],
        'manage-features' => ['add-features' => 'Add', 'edit-features' => 'Edit', 'delete-features' => 'Delete'],
    ];

    /** Not tied to one menu: what is shown on every page. Card on the role form => [permission => label] */
    public const SHOWN = [
        'Contact details' => [ // App\Support\LibraryContact
            'view-full-mobile' => 'Show full mobile number',
            'view-full-email' => 'Show full e-mail',
        ],
        'Financial summary' => [ // what libraries paid to Libraro; plan price lists are not hidden
            'view-financials' => 'Show revenue and payment amounts',
        ],
    ];

    /** Menus whose page sits behind another menu's permission: menu permission => the one it needs. */
    public const MENU_NEEDS = [
        'crm-view-lead-list' => 'crm-view-leads',
        'crm-view-follow-ups' => 'crm-view-leads',
        'crm-view-call-log' => 'crm-view-leads',
    ];

    /** The permission that must be held together with $name, or null. */
    public static function needs(string $name): ?string
    {
        foreach (self::ACTIONS as $menu => $actions) {
            if (isset($actions[$name])) {
                return $menu;
            }
        }

        return self::MENU_NEEDS[$name] ?? null;
    }
}
