<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets Libraro keep a branch (test / demo accounts) out of the public library directory
 * (/libraries pages, nearby lists, libraries sitemap) and out of Google: 1 = listed
 * (default), 0 = hidden. Same change as database/live-sql/2026_12_27_branches_show_in_directory.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('branches', 'show_in_directory')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->boolean('show_in_directory')->default(true)->after('seo_slug');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('branches', 'show_in_directory')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropColumn('show_in_directory');
            });
        }
    }
};
