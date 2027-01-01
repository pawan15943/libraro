<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin panel: every menu gets its own permission, and every module its action permissions
 * (add / edit / delete …, see App\Support\AdminPermissions). Before, some menus shared one
 * (Festivals and Banners used App Settings') and a menu's permission allowed everything on its page.
 *
 * Nobody loses access: whoever holds the old permission gets the new ones it used to cover. The four
 * in NEW_ONLY were super admin only, so they are given to nobody.
 * Same as database/live-sql/2027_01_02_admin_menu_action_permissions.sql.
 */
return new class extends Migration
{
    /** old permission => new ones it used to cover */
    private const COVERED = [
        'manage-libraries' => ['add-libraries', 'edit-libraries', 'send-library-reminders', 'add-branches', 'edit-branches', 'manage-branch-plans'],
        'manage-subscriptions' => ['add-subscriptions', 'edit-subscriptions', 'delete-subscriptions'],
        'manage-permissions' => ['add-plan-permissions', 'edit-plan-permissions', 'delete-plan-permissions'],
        'crm-view-leads' => ['crm-view-lead-list', 'crm-view-follow-ups', 'crm-view-call-log'],
        'manage-website-pages' => ['add-pages', 'edit-pages', 'delete-pages'],
        'manage-blogs' => ['add-blogs', 'edit-blogs', 'delete-blogs'],
        'manage-app' => ['edit-app-settings', 'manage-app-banners', 'add-banners', 'edit-banners', 'delete-banners', 'manage-festivals', 'add-festivals', 'edit-festivals', 'delete-festivals'],
        'manage-notifications' => ['send-notifications', 'edit-notifications', 'delete-notifications'],
        'view-users' => ['add-users', 'edit-users', 'delete-users'],
        'view-roles' => ['add-roles', 'edit-roles', 'delete-roles'],
        'view-permissions' => ['add-admin-permissions', 'edit-admin-permissions', 'delete-admin-permissions'],
        'manage-masters' => ['add-states-cities', 'edit-states-cities', 'delete-states-cities', 'manage-how-to-use', 'add-help-topics', 'edit-help-topics', 'delete-help-topics'],
        'manage-videos' => ['add-videos', 'delete-videos'],
        'manage-features' => ['add-features', 'edit-features', 'delete-features'],
    ];

    private const NEW_ONLY = ['change-library-status', 'manage-library-payments', 'delete-branches', 'delete-libraries'];

    /** should exist already; created when a database misses one */
    private const MENU_PERMISSIONS = ['view-dashboard', 'manage-libraries', 'view-subscriptions', 'manage-permissions', 'manage-website-pages', 'manage-blogs', 'manage-demo-requests', 'manage-inquiries', 'view-users', 'view-roles', 'view-permissions', 'manage-features', 'manage-videos', 'manage-notifications', 'manage-masters', 'manage-app'];

    /** menus.url => menus.has_permissions */
    private const MENUS = [
        'home' => 'view-dashboard',
        'library' => 'manage-libraries',
        'subscription.master' => 'view-subscriptions',
        'admin.subscriptions' => 'view-subscriptions',
        'permissions' => 'manage-permissions',
        'page' => 'manage-website-pages',
        'blogs' => 'manage-blogs',
        'demo' => 'manage-demo-requests',
        'inquiry' => 'manage-inquiries',
        'admin.users' => 'view-users',
        'admin.roles' => 'view-roles',
        'admin-permissions' => 'view-permissions',
        'admin.masters' => 'manage-masters',
        'admin.masters.howto' => 'manage-how-to-use',
        'admin.app.festivals' => 'manage-festivals',
        'videos.index' => 'manage-videos',
        'feature.create' => 'manage-features',
        'admin.app.settings' => 'manage-app',
        'admin.app.banners' => 'manage-app-banners',
        'admin.notifications.index' => 'manage-notifications',
        'crm.dashboard' => 'crm-view-dashboard',
        'crm.queue' => 'crm-view-leads',
        'crm.leads.index' => 'crm-view-lead-list',
        'crm.reminders.index' => 'crm-view-follow-ups',
        'crm.calls.index' => 'crm-view-call-log',
        'crm.import' => 'crm-import-leads',
        'crm.settings.index' => 'crm-manage-settings',
    ];

    public function up(): void
    {
        $id = fn ($name) => DB::table('permissions')->where('guard_name', 'web')->where('name', $name)->value('id');
        $firstRun = ! $id('add-libraries'); // a second run must not give back what was unticked since

        DB::transaction(function () use ($id, $firstRun) {
            foreach ([...self::MENU_PERMISSIONS, ...collect(self::COVERED)->flatten(), ...self::NEW_ONLY] as $name) {
                DB::table('permissions')->insertOrIgnore([
                    'name' => $name, 'slug' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            foreach ($firstRun ? self::COVERED : [] as $old => $names) {
                if (! $oldId = $id($old)) {
                    continue;
                }
                $users = DB::table('admin_user_permissions')->where('permission_id', $oldId)->pluck('user_id');
                $roles = DB::table('role_has_permissions')->where('permission_id', $oldId)->pluck('role_id');
                foreach ($names as $name) {
                    $newId = $id($name);
                    DB::table('admin_user_permissions')->insertOrIgnore($users->map(fn ($u) => [
                        'user_id' => $u, 'permission_id' => $newId, 'created_at' => now(), 'updated_at' => now(),
                    ])->all());
                    DB::table('role_has_permissions')->insertOrIgnore($roles->map(fn ($r) => ['role_id' => $r, 'permission_id' => $newId])->all());
                }
            }

            foreach (self::MENUS as $url => $name) {
                DB::table('menus')->where('guard', 'web')->where('url', $url)->update(['has_permissions' => $name]);
            }
        });

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $shared = ['admin.masters.howto' => 'manage-masters', 'admin.app.festivals' => 'manage-app', 'admin.app.banners' => 'manage-app',
            'crm.leads.index' => 'crm-view-leads', 'crm.reminders.index' => 'crm-view-leads', 'crm.calls.index' => 'crm-view-leads'];
        foreach ($shared as $url => $name) {
            DB::table('menus')->where('guard', 'web')->where('url', $url)->update(['has_permissions' => $name]);
        }
        $ids = DB::table('permissions')->where('guard_name', 'web')
            ->whereIn('name', [...collect(self::COVERED)->flatten(), ...self::NEW_ONLY])->pluck('id');
        DB::table('admin_user_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
