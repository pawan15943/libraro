<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Library SEO + trust details (Settings → Search listing / Trust, docs/LIBRARY_SEO.md). One row per library in
// library_settings, used on every branch's public page (/{slug}): keywords, share image, year started and
// social / website links (shown on the page and as schema.org sameAs).
return new class extends Migration
{
    private array $columns = [
        'seo_keywords' => ['string', 255],
        'seo_share_image' => ['string', 255],
        'established_year' => ['smallInteger', null],
        'website_url' => ['string', 255],
        'instagram_url' => ['string', 255],
        'facebook_url' => ['string', 255],
        'youtube_url' => ['string', 255],
    ];

    public function up(): void
    {
        Schema::table('library_settings', function (Blueprint $table) {
            foreach ($this->columns as $name => [$type, $len]) {
                if (Schema::hasColumn('library_settings', $name)) {
                    continue;
                }
                $type === 'smallInteger'
                    ? $table->unsignedSmallInteger($name)->nullable()
                    : $table->string($name, $len)->nullable();
            }
        });
    }

    public function down(): void
    {
        foreach (array_keys($this->columns) as $column) {
            if (Schema::hasColumn('library_settings', $column)) {
                Schema::table('library_settings', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
