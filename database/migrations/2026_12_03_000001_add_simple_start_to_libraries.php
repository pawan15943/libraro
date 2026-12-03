<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Simple start (App\Support\FeatureToggles::basicHidden): 1 = the library registered after this change, so
// its first branch began with only the basic options and the owner can always open More features.
// Existing libraries stay 0 and nothing about them changes.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('libraries', 'simple_start')) {
            Schema::table('libraries', function (Blueprint $table) {
                $table->boolean('simple_start')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('libraries', 'simple_start')) {
            Schema::table('libraries', function (Blueprint $table) {
                $table->dropColumn('simple_start');
            });
        }
    }
};
