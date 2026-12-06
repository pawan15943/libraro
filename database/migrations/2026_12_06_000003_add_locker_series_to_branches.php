<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Locker numbers per branch (App\Services\LockerService, docs/LOCKERS.md): the owner enters a series such as
// 001 – 050 or A-01 – A-20. learners.locker_no keeps the plain number (1 … 50); the label is
// locker_prefix + the number padded to locker_pad digits. No series (locker_from NULL) = the old free text.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            if (! Schema::hasColumn('branches', 'locker_prefix')) {
                $table->string('locker_prefix', 20)->nullable();
            }
            if (! Schema::hasColumn('branches', 'locker_from')) {
                $table->unsignedInteger('locker_from')->nullable();
            }
            if (! Schema::hasColumn('branches', 'locker_to')) {
                $table->unsignedInteger('locker_to')->nullable();
            }
            if (! Schema::hasColumn('branches', 'locker_pad')) {
                $table->unsignedTinyInteger('locker_pad')->default(0);
            }
        });
    }

    public function down(): void
    {
        foreach (['locker_prefix', 'locker_from', 'locker_to', 'locker_pad'] as $column) {
            if (Schema::hasColumn('branches', $column)) {
                Schema::table('branches', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
