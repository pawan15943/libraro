<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Renewal window per branch (renewWindowDays()): how many days before a plan ends the learner can be
// renewed or upgraded: panel Renew / Upgrade buttons, the QR renew form, the reminder pay link, the
// learner app, and the checks when a QR / app renewal is saved or approved. 5 = the old fixed value.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('branches', 'renew_window_days')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->unsignedTinyInteger('renew_window_days')->default(5);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('branches', 'renew_window_days')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropColumn('renew_window_days');
            });
        }
    }
};
