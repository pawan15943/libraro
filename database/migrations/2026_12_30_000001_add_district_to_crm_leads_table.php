<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CRM leads get a District next to City, so the lead list can be
     * filtered by district as well as by city.
     */
    public function up(): void
    {
        if (Schema::hasTable('crm_leads') && ! Schema::hasColumn('crm_leads', 'district')) {
            Schema::table('crm_leads', function (Blueprint $table) {
                $table->string('district', 100)->nullable()->after('city')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('crm_leads', 'district')) {
            Schema::table('crm_leads', function (Blueprint $table) {
                $table->dropIndex(['district']);
                $table->dropColumn('district');
            });
        }
    }
};
