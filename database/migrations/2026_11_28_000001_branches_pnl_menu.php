<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Branches P&L" in the library sidebar, right below Reports: every branch's revenue, expenses
 * and profit / loss together (reports.branches). Same permission as Reports. The sidebar hides
 * it for libraries with a single branch.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('menus')->where('guard', 'library')->whereNull('parent_id')->where('url', 'reports.branches')->whereNull('deleted_at')->exists();
        if (! $exists) {
            DB::table('menus')->insert([
                'name' => 'Branches P&L', 'url' => 'reports.branches', 'icon' => 'fa fa-building', 'parent_id' => null, 'order' => 5,
                'guard' => 'library', 'status' => 1, 'has_permissions' => 'Manage Report', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('menus')->where('guard', 'library')->whereNull('parent_id')->where('url', 'reports.branches')->delete();
    }
};
