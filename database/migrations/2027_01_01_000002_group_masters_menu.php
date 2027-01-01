<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin sidebar: Masters becomes a parent with State & City, How to Use, Festivals and Video Tutorials.
 * Menu rows only (guard web). Matching SQL for live: database/live-sql/2027_01_01_masters_menu.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        $masters = $this->top('admin.masters');
        if (! $masters) {
            return;
        }
        foreach ([['State & City', 'admin.masters', 1], ['How to Use', 'admin.masters.howto', 2]] as [$name, $url, $order]) {
            if (! DB::table('menus')->where('guard', 'web')->where('parent_id', $masters)->where('url', $url)->exists()) {
                DB::table('menus')->insert([
                    'parent_id' => $masters, 'name' => $name, 'url' => $url, 'icon' => null, 'guard' => 'web',
                    'has_permissions' => 'manage-masters', 'order' => $order, 'status' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        DB::table('menus')->where('guard', 'web')->where('url', 'admin.app.festivals')->update(['parent_id' => $masters, 'order' => 3]);
        DB::table('menus')->where('guard', 'web')->where('url', 'videos.index')->update(['parent_id' => $masters, 'order' => 4, 'name' => 'Video Tutorials']);
        DB::table('menus')->where('guard', 'web')->where('url', 'admin.notifications.index')->whereNotNull('parent_id')->update(['order' => 3]);
    }

    public function down(): void
    {
        $masters = $this->top('admin.masters');
        DB::table('menus')->where('guard', 'web')->where('url', 'admin.app.festivals')->update(['parent_id' => $this->top('admin.app.settings'), 'order' => 3]);
        DB::table('menus')->where('guard', 'web')->where('url', 'videos.index')->update(['parent_id' => $this->top('page'), 'order' => 4, 'name' => 'Video Upload']);
        if ($masters) {
            DB::table('menus')->where('guard', 'web')->where('parent_id', $masters)->whereIn('url', ['admin.masters', 'admin.masters.howto'])->delete();
        }
    }

    private function top(string $url): ?int
    {
        return DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->whereNull('deleted_at')->where('url', $url)->value('id');
    }
};
