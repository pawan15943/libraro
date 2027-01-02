<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The image banner the library app already shows among its profile banners becomes a row in app_banners,
 * so the admin can change it. Matching SQL for live: database/live-sql/2027_01_02_library_profile_banner.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('app_banners')->where('app', 'library')->where('slot', 'profile_slider')->exists()) {
            return;
        }
        DB::table('app_banners')->insert([
            'app' => 'library', 'slot' => 'profile_slider', 'image' => 'img/slider/topbanner.jpeg',
            'sort_order' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('app_banners')->where('app', 'library')->where('slot', 'profile_slider')
            ->where('image', 'img/slider/topbanner.jpeg')->delete();
    }
};
