<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who reminded which library to renew, when and how (admin panel). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('library_renewal_reminders')) {
            return;
        }
        Schema::create('library_renewal_reminders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('library_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('channel', 10);
            $table->date('plan_end')->nullable();
            $table->text('message');
            $table->timestamp('created_at')->nullable();
            $table->index(['library_id', 'created_at'], 'lib_renewal_reminders_lib_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_renewal_reminders');
    }
};
