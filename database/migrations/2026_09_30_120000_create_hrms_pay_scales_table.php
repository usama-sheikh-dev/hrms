<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_pay_scales')) {
            return;
        }

        Schema::create('hrms_pay_scales', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employeeTypeId');
            $table->string('name', 50);
            $table->unsignedInteger('sortOrder')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('employeeTypeId')
                ->references('id')
                ->on('hrms_employee_types')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unique(['employeeTypeId', 'name'], 'hrms_pay_scales_type_name_unique');
            $table->index(['employeeTypeId', 'status', 'sortOrder'], 'hrms_pay_scales_type_status_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_pay_scales');
    }
};
