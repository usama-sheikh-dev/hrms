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
            $table->string('employee_code', 20)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 150)->unique();
            $table->string('phone', 20)->nullable();
            $table->string('cnic', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->text('address')->nullable();
            $table->string('profile_photo', 255)->nullable();
            $table->foreignId('department_id')
                ->constrained('hrms_departments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('designation_id')
                ->constrained('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('manager_id')
                ->nullable()
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'intern'])->default('full_time');
            $table->date('joining_date');
            $table->enum('status', ['active', 'inactive', 'suspended', 'resigned'])->default('active');
            // Signed INT to match login.loginId (int(11))
            $table->integer('user_id')->nullable()->comment('login.loginId');
            $table->timestamps();

            $table->foreign('user_id')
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
