<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// More learner windows per branch (branchDays()):
//   change_plan_days — Change Plan is open for this many days from the plan start (7 = the old fixed value)
//   edit_plan_days   — Edit Plan is open for this many days from the plan start (3 = the old fixed value)
//   restore_days     — a deleted learner can be restored within this many days of the delete; 0 = no limit
//                      (the old behaviour: only "plan not ended" was checked)
return new class extends Migration
{
    private array $columns = [
        'change_plan_days' => 7,
        'edit_plan_days' => 3,
        'restore_days' => 0,
    ];

    public function up(): void
    {
        foreach ($this->columns as $column => $default) {
            if (! Schema::hasColumn('branches', $column)) {
                Schema::table('branches', function (Blueprint $table) use ($column, $default) {
                    $column === 'restore_days'
                        ? $table->unsignedSmallInteger($column)->default($default)
                        : $table->unsignedTinyInteger($column)->default($default);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->columns) as $column) {
            if (Schema::hasColumn('branches', $column)) {
                Schema::table('branches', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
