<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Staff attendance (docs/STAFF_ATTENDANCE.md): one row per staff member, branch and day. The first scan of the
// day sets in_time, every later scan moves out_time. Each scan itself is kept in staff_attendance_logs.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_attendances')) {
            return;
        }
        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('library_id')->index();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('library_user_id');
            $table->date('date');
            $table->dateTime('in_time');
            $table->dateTime('out_time')->nullable();
            $table->unsignedSmallInteger('punches')->default(1);
            $table->timestamps();

            $table->unique(['library_user_id', 'branch_id', 'date'], 'staff_att_user_branch_date_unique');
            $table->index(['branch_id', 'date'], 'staff_att_branch_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendances');
    }
};
