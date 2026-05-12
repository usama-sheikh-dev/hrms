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
                $table->foreignId('employee_id')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->date('leave_from');
                $table->date('leave_to');
                $table->integer('total_days')->nullable();
                $table->string('status', 50)->nullable();
                $table->integer('approved_by')->nullable()->comment('login.loginId or internal user id');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hrms_leave_segments')) {
            Schema::create('hrms_leave_segments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('leave_request_id')
                    ->constrained('hrms_leave_requests')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('pay_type_id')
                    ->constrained('hrms_leave_paytypes')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->date('segment_from')->nullable();
                $table->date('segment_to')->nullable();
                $table->integer('days_count')->nullable();
                $table->unsignedTinyInteger('segment_order')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_leave_segments');
        Schema::dropIfExists('hrms_leave_requests');
    }
};
