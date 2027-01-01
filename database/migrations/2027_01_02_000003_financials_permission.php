<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin panel: permission to see revenue and payment amounts (dashboard, library payments).
 * Given to nobody: until a role gets it only the super admin sees them.
 * Same as database/live-sql/2027_01_02_financials_permission.sql.
 */
return new class extends Migration
{
    private const NAMES = ['view-financials'];

    public function up(): void
    {
        foreach (self::NAMES as $name) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name, 'slug' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', self::NAMES)->delete();
    }
};
