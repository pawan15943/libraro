<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clean, city-scoped URL name for the public library page:
 * /libraries/{city}/{seo_slug}. Filled in by LibraryDirectoryService the first
 * time a page or sitemap needs it, and never changed afterwards so the URL stays
 * stable even if the branch is renamed. The old `slug` column is kept untouched
 * and the old /{slug} URLs 301-redirect to the new ones.
 * Same change as database/live-sql/2026_12_27_branches_seo_slug.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('branches', 'seo_slug')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('seo_slug', 191)->nullable()->after('slug');
                $table->index(['city_id', 'seo_slug'], 'branches_city_seo_slug_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('branches', 'seo_slug')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropIndex('branches_city_seo_slug_index');
                $table->dropColumn('seo_slug');
            });
        }
    }
};
