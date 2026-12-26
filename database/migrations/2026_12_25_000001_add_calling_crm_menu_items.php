<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Superadmin sidebar entry for the Calling CRM (docs/CALLING_CRM.md): a "Calling CRM"
 * parent with one child per CRM screen, each behind its crm-* permission.
 * Runs after 2026_11_11_000001_create_calling_crm_tables, which creates those permissions.
 */
return new class extends Migration
{
    private const PARENT_URL = 'crm.queue';

    private const CHILDREN = [
        ['Lead Dashboard', 'crm.dashboard', 'crm-view-dashboard'],
        ['Call Queue', 'crm.queue', 'crm-view-leads'],
        ['All Leads', 'crm.leads.index', 'crm-view-leads'],
        ['Follow-ups', 'crm.reminders.index', 'crm-view-leads'],
        ['Call Log', 'crm.calls.index', 'crm-view-leads'],
        ['Import Leads', 'crm.import', 'crm-import-leads'],
        ['CRM Settings', 'crm.settings.index', 'crm-manage-settings'],
    ];

    public function up(): void
    {
        $exists = DB::table('menus')->whereNull('parent_id')->where('name', 'Calling CRM')->where('guard', 'web')->exists();
        if ($exists) {
            return;
        }

        $now = now();
        $parentId = DB::table('menus')->insertGetId([
            'parent_id' => null,
            'name' => 'Calling CRM',
            'url' => self::PARENT_URL,
            'icon' => 'fa-solid fa-headset',
            'guard' => 'web',
            'has_permissions' => 'crm-view-leads',
            'order' => (DB::table('menus')->whereNull('parent_id')->max('order') ?? 0) + 1,
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (self::CHILDREN as $i => [$name, $url, $permission]) {
            DB::table('menus')->insert([
                'parent_id' => $parentId,
                'name' => $name,
                'url' => $url,
                'icon' => null,
                'guard' => 'web',
                'has_permissions' => $permission,
                'order' => $i + 1,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $parentIds = DB::table('menus')->whereNull('parent_id')->where('name', 'Calling CRM')->where('guard', 'web')->pluck('id');
        DB::table('menus')->whereIn('parent_id', $parentIds)->delete();
        DB::table('menus')->whereIn('id', $parentIds)->delete();
    }
};
