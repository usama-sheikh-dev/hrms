<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_employees', function (Blueprint $table) {
            $table->id();
            $table->string('employeeCode', 20)->unique();
            $table->string('firstName', 100);
            $table->string('lastName', 100);
            $table->string('email', 150)->unique();
            $table->string('phone', 20)->nullable();
            $table->string('cnic', 20)->nullable();
            $table->date('dateOfBirth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->text('address')->nullable();
            $table->string('profilePhoto', 255)->nullable();
            $table->foreignId('departmentId')
                ->constrained('hrms_departments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('designationId')
                ->constrained('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('managerId')
                ->nullable()
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->enum('employmentType', ['full_time', 'part_time', 'contract', 'intern'])->default('full_time');
            $table->date('joiningDate');
            $table->enum('status', ['active', 'inactive', 'suspended', 'resigned'])->default('active');
            // Signed INT to match login.loginId (int(11))
            $table->integer('userId')->nullable()->comment('login.loginId');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('userId')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employees');
    }
};
