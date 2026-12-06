<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Google Business Profile link per branch (Settings → Google profile). Dashboard "View your Google profile"
// opens it, and the public page links to it ("See us on Google").
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('branches', 'google_profile_url')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('google_profile_url', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('branches', 'google_profile_url')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropColumn('google_profile_url');
            });
        }
    }
};
