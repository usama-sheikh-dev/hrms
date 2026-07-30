<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_leave_requests')) {
            Schema::create('hrms_leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->date('leaveFrom');
                $table->date('leaveTo');
                $table->integer('totalDays')->nullable();
                $table->string('status', 50)->nullable();
                $table->integer('approvedBy')->nullable()->comment('login.loginId or internal user id');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_leave_segments')) {
            Schema::create('hrms_leave_segments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('leaveRequestId')
                    ->constrained('hrms_leave_requests')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('payTypeId')
                    ->constrained('hrms_leave_paytypes')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->date('segmentFrom')->nullable();
                $table->date('segmentTo')->nullable();
                $table->integer('daysCount')->nullable();
                $table->unsignedTinyInteger('segmentOrder')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_leave_segments');
        Schema::dropIfExists('hrms_leave_requests');
    }
};
