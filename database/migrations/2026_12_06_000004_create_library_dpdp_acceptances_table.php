<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DPDP Act: a library accepts the data-protection terms (Settings → Data protection) before it downloads
 * learner consent forms. One row per acceptance (who, when, which version), kept as an audit trail.
 * docs/DPDP.md
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('library_dpdp_acceptances')) {
            return;
        }
        Schema::create('library_dpdp_acceptances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('library_id')->index();
            $table->string('version', 20);
            $table->string('accepted_name', 150);
            $table->string('accepted_role', 50)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('accepted_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_dpdp_acceptances');
    }
};
