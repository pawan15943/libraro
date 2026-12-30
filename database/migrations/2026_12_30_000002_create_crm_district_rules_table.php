<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * District-wise auto assignment: a new (unassigned) CRM lead whose
     * district matches a rule goes to that rule's agent.
     */
    public function up(): void
    {
        if (! Schema::hasTable('crm_district_rules')) {
            Schema::create('crm_district_rules', function (Blueprint $table) {
                $table->id();
                $table->string('district', 100)->unique();
                $table->unsignedBigInteger('user_id')->index(); // agent (users.id)
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_district_rules');
    }
};
