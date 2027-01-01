<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin sidebar: "Add Feature" moves from Manage Website to Masters, as "Features".
 * Same page and same permission (manage-features); one menu row changes.
 * Matching SQL for live: database/live-sql/2027_01_01_features_menu_and_crm_district_rules.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->move('admin.masters', 'Features', 5);
    }

    public function down(): void
    {
        $this->move('page', 'Add Feature', 3);
    }

    private function move(string $parentUrl, string $name, int $order): void
    {
        $parent = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->whereNull('deleted_at')->where('url', $parentUrl)->value('id');
        if ($parent) {
            DB::table('menus')->where('guard', 'web')->where('url', 'feature.create')
                ->update(['parent_id' => $parent, 'name' => $name, 'order' => $order, 'updated_at' => now()]);
        }
    }
};
