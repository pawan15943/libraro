<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Language of the library panel (menus, buttons, messages): en, hi, gu, ta, pa — App\Support\PanelLanguage
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('libraries', 'panel_language')) {
            Schema::table('libraries', function (Blueprint $table) {
                $table->string('panel_language', 5)->default('en');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('libraries', 'panel_language')) {
            Schema::table('libraries', function (Blueprint $table) {
                $table->dropColumn('panel_language');
            });
        }
    }
};
