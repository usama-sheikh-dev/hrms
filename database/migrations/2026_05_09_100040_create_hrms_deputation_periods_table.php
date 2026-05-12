<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_deputation_periods')) {
            return;
        }

        Schema::create('hrms_deputation_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('direction', 50)->nullable();
            $table->foreignId('parent_org_id')
                ->nullable()
                ->constrained('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('borrowing_org_id')
                ->nullable()
                ->constrained('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('position_at_departure', 255)->nullable();
            $table->date('initial_period_from')->nullable();
            $table->date('initial_period_to')->nullable();
            $table->date('extended_period_from')->nullable();
            $table->date('extended_period_to')->nullable();
            $table->string('status', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_deputation_periods');
    }
};
