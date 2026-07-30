<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_attendance')) {
            return;
        }

        Schema::create('hrms_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->date('attendanceDate');
            $table->time('checkInTime')->nullable();
            $table->time('checkOutTime')->nullable();
            $table->decimal('totalHours', 5, 2)->nullable();
            $table->enum('status', ['present', 'absent', 'late', 'half_day', 'on_leave'])->default('present');
            $table->text('checkInNote')->nullable();
            $table->text('checkOutNote')->nullable();
            $table->integer('markedBy')->nullable()->comment('login.loginId when HR marks manually');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['employeeId', 'attendanceDate']);
        });

        if (Schema::hasTable('login')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->foreign('markedBy')
                    ->references('loginId')
                    ->on('login')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_attendance');
    }
};
