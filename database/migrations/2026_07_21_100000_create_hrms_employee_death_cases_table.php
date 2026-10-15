<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_death_cases')) {
            return;
        }

        Schema::create('hrms_employee_death_cases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employeeId');
            $table->date('dateOfDeath');
            $table->string('placeOfDeath', 255)->nullable();
            $table->unsignedBigInteger('deathCauseId')->nullable();
            $table->string('deathCertificateNo', 100)->nullable();
            $table->date('intimationDate')->nullable();
            $table->string('caseReference', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->string('documentPath', 500)->nullable();
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();

            $table->foreign('employeeId')->references('id')->on('hrms_employees')->cascadeOnDelete();
            $table->index(['employeeId', 'dateOfDeath'], 'hrms_death_case_emp_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_death_cases');
    }
};
