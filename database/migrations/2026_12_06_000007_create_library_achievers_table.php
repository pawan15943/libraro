<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Student selections (Settings → Student selections, docs/LIBRARY_SEO.md): selected students / toppers of a
// library, entered once and shown on the public page of every branch of that library.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('library_achievers')) {
            return;
        }
        Schema::create('library_achievers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('library_id')->index();
            $table->string('name', 120);
            $table->string('photo', 255)->nullable();
            $table->string('exam', 120);
            $table->string('result', 120);
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_achievers');
    }
};
