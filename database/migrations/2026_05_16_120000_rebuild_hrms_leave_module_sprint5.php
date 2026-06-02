<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 5 leave module: leave types, balances (with stored generated remainingDays),
 * leave requests (replaces legacy pay-type + segment model).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('hrms_leave_segments');
        Schema::dropIfExists('hrms_leave_requests');
        Schema::dropIfExists('hrms_leave_paytypes');

        Schema::enableForeignKeyConstraints();

        if (! Schema::hasTable('hrms_leave_types')) {
            Schema::create('hrms_leave_types', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->unsignedSmallInteger('maxDays');
                $table->boolean('isPaid')->default(true);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_leave_balances')) {
            Schema::create('hrms_leave_balances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('leaveTypeId')
                    ->constrained('hrms_leave_types')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('year');
                $table->unsignedSmallInteger('totalDays');
                $table->unsignedSmallInteger('usedDays')->default(0);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->unique(['employeeId', 'leaveTypeId', 'year'], 'hrms_leave_balances_emp_type_year_unique');
            });

            $driver = Schema::getConnection()->getDriverName();
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement('ALTER TABLE hrms_leave_balances ADD COLUMN remainingDays INT GENERATED ALWAYS AS (totalDays - usedDays) STORED');
            }
        }

        if (! Schema::hasTable('hrms_leave_requests')) {
            Schema::create('hrms_leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('leaveTypeId')
                    ->constrained('hrms_leave_types')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->date('startDate');
                $table->date('endDate');
                $table->unsignedSmallInteger('totalDays');
                $table->text('reason')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
                $table->integer('approvedBy')->nullable()->comment('login.loginId');
                $table->text('approvalNote')->nullable();
                $table->timestamp('approvedAt')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });

            if (Schema::hasTable('login')) {
                Schema::table('hrms_leave_requests', function (Blueprint $table): void {
                    $table->foreign('approvedBy')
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
        Schema::dropIfExists('hrms_leave_requests');
        Schema::dropIfExists('hrms_leave_balances');
        Schema::dropIfExists('hrms_leave_types');
    }
};
