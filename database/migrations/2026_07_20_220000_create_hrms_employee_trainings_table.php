<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_trainings')) {
            return;
        }

        Schema::create('hrms_employee_trainings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employeeId');
            $table->string('title', 255);
            $table->string('locationType', 20)->nullable()->comment('local or foreign');
            $table->string('organizedBy', 255)->nullable();
            $table->string('countryCity', 255)->nullable();
            $table->date('dateFrom')->nullable();
            $table->date('dateTo')->nullable();
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();

            $table->foreign('employeeId')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnDelete();

            $table->index(['employeeId', 'dateFrom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_trainings');
    }
};
