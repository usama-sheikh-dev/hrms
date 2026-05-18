<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_job_applications') && ! Schema::hasColumn('hrms_job_applications', 'convertedEmployeeId')) {
            Schema::table('hrms_job_applications', function (Blueprint $table): void {
                $table->foreignId('convertedEmployeeId')
                    ->nullable()
                    ->after('notes')
                    ->constrained('hrms_employees')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_onboarding_tasks')) {
            Schema::create('hrms_onboarding_tasks', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 200);
                $table->boolean('isDefault')->default(true);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_employee_onboarding')) {
            Schema::create('hrms_employee_onboarding', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('taskId')
                    ->constrained('hrms_onboarding_tasks')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->enum('status', ['pending', 'completed'])->default('pending');
                $table->integer('completedBy')->nullable()->comment('login.loginId');
                $table->timestamp('completedAt')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->unique(['employeeId', 'taskId']);
            });

            if (Schema::hasTable('login')) {
                Schema::table('hrms_employee_onboarding', function (Blueprint $table): void {
                    $table->foreign('completedBy')
                        ->references('loginId')
                        ->on('login')
                        ->nullOnDelete()
                        ->cascadeOnUpdate();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_onboarding');

        Schema::dropIfExists('hrms_onboarding_tasks');

        if (Schema::hasTable('hrms_job_applications') && Schema::hasColumn('hrms_job_applications', 'convertedEmployeeId')) {
            Schema::table('hrms_job_applications', function (Blueprint $table): void {
                $table->dropForeign(['convertedEmployeeId']);
            });
            Schema::table('hrms_job_applications', function (Blueprint $table): void {
                $table->dropColumn('convertedEmployeeId');
            });
        }
    }
};
