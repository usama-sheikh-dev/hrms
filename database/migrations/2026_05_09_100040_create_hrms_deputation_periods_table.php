<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_appointment_periods')) {
            return;
        }

        Schema::create('hrms_employee_appointment_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('employeeTypeId')
                ->nullable()
                ->constrained('hrms_employee_types')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->date('periodFrom')->nullable();
            $table->date('periodTo')->nullable();
            $table->date('extensionFrom')->nullable();
            $table->date('extensionTo')->nullable();
            $table->string('status', 50)->nullable();
            $table->json('context')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_appointment_periods');
    }
};
