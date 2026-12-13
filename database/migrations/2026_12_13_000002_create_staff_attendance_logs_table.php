<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Staff attendance (docs/STAFF_ATTENDANCE.md): every QR scan a staff member makes, in or out.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_attendance_logs')) {
            return;
        }
        Schema::create('staff_attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('library_id')->index();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('library_user_id');
            $table->unsignedBigInteger('staff_attendance_id')->nullable()->index();
            $table->dateTime('punch_at');
            $table->string('type', 10); // in | out
            $table->string('source', 20)->default('QR');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['library_user_id', 'punch_at'], 'staff_att_logs_user_punch_index');
            $table->index(['branch_id', 'punch_at'], 'staff_att_logs_branch_punch_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendance_logs');
    }
};
