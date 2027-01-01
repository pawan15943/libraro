<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin panel: two permissions to see phone numbers and e-mails of libraries and CRM leads in full.
 * Given to nobody: until a role gets them only the super admin sees the full values.
 * Same as database/live-sql/2027_01_02_contact_view_permissions.sql.
 */
return new class extends Migration
{
    private const NAMES = ['view-full-mobile', 'view-full-email'];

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
