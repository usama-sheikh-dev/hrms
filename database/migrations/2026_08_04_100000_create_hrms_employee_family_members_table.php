<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_family_members')) {
            return;
        }

        Schema::create('hrms_employee_family_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('name', 255);
            $table->date('dateOfBirth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('relationship', 50)->nullable();
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['employeeId', 'sortOrder']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_family_members');
    }
};
