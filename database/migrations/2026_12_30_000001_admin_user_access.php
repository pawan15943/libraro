<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin panel (web guard) user access — library owners, staff, learners and the API are untouched.
 * 1. users.status (1 = active, 0 = inactive) so an admin user can be deactivated.
 * 2. "Notifications" admin menu gets its own permission (manage-notifications); it had none, so every admin user saw it.
 * 3. "Limo AI" admin menu is hidden: its routes do not exist yet (links went to '#').
 * 4. "Add Feature" and "Video Upload" move under "Manage Website" (they hung under a learner menu, so never showed).
 * 5. Roles become templates: each existing admin user keeps what their role gave them, as direct permissions.
 * Rows are found by name, not id, so it runs the same on live. Matching SQL: database/live-sql/2026_12_30_admin_user_access.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('status')->default(1)->after('password');
            });
        }

        $now = now();

        if (! DB::table('permissions')->where('name', 'manage-notifications')->where('guard_name', 'web')->exists()) {
            DB::table('permissions')->insert(['name' => 'manage-notifications', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        }
        DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('name', 'Notifications')
            ->whereNull('has_permissions')->update(['has_permissions' => 'manage-notifications', 'updated_at' => $now]);

        $limoIds = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('name', 'Limo AI')->pluck('id');
        DB::table('menus')->where(fn ($q) => $q->whereIn('id', $limoIds)->orWhereIn('parent_id', $limoIds))
            ->update(['status' => 0, 'updated_at' => $now]);

        $websiteId = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('name', 'Manage Website')->whereNull('deleted_at')->value('id');
        if ($websiteId) {
            DB::table('menus')->where('guard', 'web')->where('name', 'Add Feature')->update(['parent_id' => $websiteId, 'order' => 5, 'updated_at' => $now]);
            DB::table('menus')->where('guard', 'web')->where('name', 'Video Upload')->update(['parent_id' => $websiteId, 'order' => 6, 'updated_at' => $now]);
        }

        DB::statement("
            INSERT IGNORE INTO admin_user_permissions (user_id, permission_id, created_at, updated_at)
            SELECT mhr.model_id, rhp.permission_id, NOW(), NOW()
            FROM model_has_roles mhr
            JOIN roles r ON r.id = mhr.role_id AND r.guard_name = 'web' AND r.name NOT IN ('superadmin', 'Super Admin')
            JOIN role_has_permissions rhp ON rhp.role_id = r.id
            WHERE mhr.model_type = 'App\\\\Models\\\\User'
        ");

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Copied role permissions (step 5) are left in place: they cannot be told apart from ticked ones.
        $now = now();
        DB::table('menus')->where('guard', 'web')->whereIn('name', ['Add Feature', 'Video Upload'])
            ->update(['parent_id' => 63, 'updated_at' => $now]);

        $limoIds = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('name', 'Limo AI')->pluck('id');
        DB::table('menus')->where(fn ($q) => $q->whereIn('id', $limoIds)->orWhereIn('parent_id', $limoIds))
            ->update(['status' => 1, 'updated_at' => $now]);

        DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('name', 'Notifications')
            ->where('has_permissions', 'manage-notifications')->update(['has_permissions' => null, 'updated_at' => $now]);
        $permId = DB::table('permissions')->where('name', 'manage-notifications')->where('guard_name', 'web')->value('id');
        if ($permId) {
            DB::table('admin_user_permissions')->where('permission_id', $permId)->delete();
            DB::table('role_has_permissions')->where('permission_id', $permId)->delete();
            DB::table('permissions')->where('id', $permId)->delete();
        }

        if (Schema::hasColumn('users', 'status')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('status'));
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
