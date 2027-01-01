<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * App Management phase B: the admin "Notifications" menu moves under App Management (4th item).
 * Same route, same permission (manage-notifications); only the menu row's parent/order change.
 * Matching SQL for live: database/live-sql/2027_01_01_app_management_notifications.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        $parentId = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('url', 'admin.app.settings')->value('id');
        if ($parentId) {
            DB::table('menus')->where('guard', 'web')->where('url', 'admin.notifications.index')
                ->update(['parent_id' => $parentId, 'order' => 4, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // back to a top-level item (it was top level, order 5)
        DB::table('menus')->where('guard', 'web')->where('url', 'admin.notifications.index')
            ->update(['parent_id' => null, 'order' => 5, 'updated_at' => now()]);
    }
};
