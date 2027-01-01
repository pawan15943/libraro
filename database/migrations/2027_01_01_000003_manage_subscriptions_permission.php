<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Subscription plans: adding / editing / switching off plans now needs "manage-subscriptions"
 * (before, "view-subscriptions" was enough). Everyone who has the view permission today also gets
 * the manage one, so nobody loses access; untick it on the user form to make someone view-only.
 * Also: the "Manage Subscriptions" parent menu pointed at a library-only page.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore([
            'name' => 'manage-subscriptions', 'slug' => 'manage-subscriptions', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $id = fn ($name) => DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->value('id');
        $view = $id('view-subscriptions');
        $manage = $id('manage-subscriptions');

        if ($view && $manage) {
            foreach (DB::table('admin_user_permissions')->where('permission_id', $view)->pluck('user_id') as $userId) {
                $row = ['user_id' => $userId, 'permission_id' => $manage];
                if (! DB::table('admin_user_permissions')->where($row)->exists()) {
                    DB::table('admin_user_permissions')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
                }
            }
            foreach (DB::table('role_has_permissions')->where('permission_id', $view)->pluck('role_id') as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $manage]);
            }
        }

        DB::table('menus')->where('guard', 'web')->where('name', 'Manage Subscriptions')
            ->where('url', 'expired.learner.report')->update(['url' => 'admin.subscriptions']);
    }

    public function down(): void
    {
        DB::table('menus')->where('guard', 'web')->where('name', 'Manage Subscriptions')
            ->where('url', 'admin.subscriptions')->update(['url' => 'expired.learner.report']);
    }
};
