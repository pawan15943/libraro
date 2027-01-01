<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin "App Management" (phase A): app_settings + app_banners tables, the manage-app permission
 * and the sidebar menu (App Management > App settings / Banners / Festivals). Admin (web guard) only.
 *
 * The apps' API is NOT changed: it still sends its hardcoded banners and env/config settings.
 * These tables only hold what the admin sets, until the API is wired to read them.
 * Matching SQL for live: database/live-sql/2027_01_01_app_management.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('app', 20);            // library | learner
                $table->string('key', 60);
                $table->text('value')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->unique(['app', 'key']);
            });
        }

        if (! Schema::hasTable('app_banners')) {
            Schema::create('app_banners', function (Blueprint $table) {
                $table->id();
                $table->string('app', 20);            // library | learner
                $table->string('slot', 40);           // dashboard_slider | home_slider | profile_slider
                $table->string('title', 150)->nullable();
                $table->string('description', 255)->nullable();
                $table->string('image', 255);         // path under public/, e.g. img/slider/last_banner_1.webp
                $table->string('link', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['app', 'slot', 'is_active']);
            });

            // the banners the apps show today (hardcoded in the API), so the admin starts from the real list
            $now = now();
            $seed = [
                ['library', 'dashboard_slider', 'Welcome to Libraro', 'img/slider/last_banner_1.webp', 1],
                ['library', 'dashboard_slider', 'Quick QR Seat Booking', 'img/slider/last_banner_2.webp', 2],
                ['library', 'dashboard_slider', 'Quick QR Attendance', 'img/slider/last_banner_3.webp', 3],
                ['library', 'dashboard_slider', 'Libraro top features', 'img/slider/last_banner_4.webp', 4],
                ['library', 'dashboard_slider', 'Why fear Libraro is here', 'img/slider/last_banner_5.webp', 5],
                ['learner', 'home_slider', 'Welcome to Libraro', 'img/slider/last_banner_1.webp', 1],
                ['learner', 'home_slider', 'Libraro top features', 'img/slider/last_banner_4.webp', 2],
                ['learner', 'home_slider', 'Why fear Libraro is here', 'img/slider/last_banner_5.webp', 3],
                ['learner', 'profile_slider', null, 'img/slider/topbanner.jpeg', 1],
                ['learner', 'profile_slider', null, 'img/slider/last_banner_4.webp', 2],
            ];
            foreach ($seed as [$app, $slot, $title, $image, $order]) {
                DB::table('app_banners')->insert([
                    'app' => $app, 'slot' => $slot, 'title' => $title, 'image' => $image,
                    'sort_order' => $order, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $now = now();
        if (! DB::table('permissions')->where('name', 'manage-app')->where('guard_name', 'web')->exists()) {
            DB::table('permissions')->insert(['name' => 'manage-app', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        }

        $parentId = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('url', 'admin.app.settings')->value('id');
        if (! $parentId) {
            $parentId = DB::table('menus')->insertGetId([
                'parent_id' => null, 'name' => 'App Management', 'url' => 'admin.app.settings', 'icon' => 'fa-solid fa-mobile-screen',
                'guard' => 'web', 'has_permissions' => 'manage-app',
                'order' => (int) DB::table('menus')->whereNull('parent_id')->max('order') + 1,
                'status' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach ([['App Settings', 'admin.app.settings', 1], ['Banners', 'admin.app.banners', 2], ['Festivals', 'admin.app.festivals', 3]] as [$name, $url, $order]) {
            if (! DB::table('menus')->where('guard', 'web')->where('parent_id', $parentId)->where('url', $url)->exists()) {
                DB::table('menus')->insert([
                    'parent_id' => $parentId, 'name' => $name, 'url' => $url, 'icon' => null, 'guard' => 'web',
                    'has_permissions' => 'manage-app', 'order' => $order, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $parentId = DB::table('menus')->where('guard', 'web')->whereNull('parent_id')->where('url', 'admin.app.settings')->value('id');
        if ($parentId) {
            DB::table('menus')->where('parent_id', $parentId)->whereIn('url', ['admin.app.settings', 'admin.app.banners', 'admin.app.festivals'])->delete();
            DB::table('menus')->where('id', $parentId)->delete();
        }
        $permId = DB::table('permissions')->where('name', 'manage-app')->where('guard_name', 'web')->value('id');
        if ($permId) {
            DB::table('admin_user_permissions')->where('permission_id', $permId)->delete();
            DB::table('role_has_permissions')->where('permission_id', $permId)->delete();
            DB::table('model_has_permissions')->where('permission_id', $permId)->delete();
            DB::table('permissions')->where('id', $permId)->delete();
        }
        Schema::dropIfExists('app_banners');
        Schema::dropIfExists('app_settings');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
