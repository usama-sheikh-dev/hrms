<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('documentType', 100);
            $table->string('fileName', 255);
            $table->string('filePath', 500);
            $table->integer('uploadedBy')->nullable()->comment('login.loginId');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('uploadedBy')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_documents');
    }
};
