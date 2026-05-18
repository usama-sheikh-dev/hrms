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
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('direction', 50)->nullable();
            $table->foreignId('parentOrgId')
                ->nullable()
                ->constrained('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('borrowingOrgId')
                ->nullable()
                ->constrained('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('positionAtDeparture', 255)->nullable();
            $table->date('initialPeriodFrom')->nullable();
            $table->date('initialPeriodTo')->nullable();
            $table->date('extendedPeriodFrom')->nullable();
            $table->date('extendedPeriodTo')->nullable();
            $table->string('status', 50)->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_deputation_periods');
    }
};
