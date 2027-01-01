<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin "Masters" hub (State + City CRUD): one permission + one sidebar menu row, admin (web guard) only.
 * Found by name, so it runs the same on live. Matching SQL: database/live-sql/2026_12_31_admin_masters_menu.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (! DB::table('permissions')->where('name', 'manage-masters')->where('guard_name', 'web')->exists()) {
            DB::table('permissions')->insert(['name' => 'manage-masters', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        }

        $exists = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('url', 'admin.masters')->exists();
        if (! $exists) {
            DB::table('menus')->insert([
                'parent_id' => null,
                'name' => 'Masters',
                'url' => 'admin.masters',
                'icon' => 'fa-solid fa-database',
                'guard' => 'web',
                'has_permissions' => 'manage-masters',
                'order' => (int) DB::table('menus')->whereNull('parent_id')->max('order') + 1,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('url', 'admin.masters')->delete();
        $permId = DB::table('permissions')->where('name', 'manage-masters')->where('guard_name', 'web')->value('id');
        if ($permId) {
            DB::table('admin_user_permissions')->where('permission_id', $permId)->delete();
            DB::table('role_has_permissions')->where('permission_id', $permId)->delete();
            DB::table('model_has_permissions')->where('permission_id', $permId)->delete();
            DB::table('permissions')->where('id', $permId)->delete();
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
