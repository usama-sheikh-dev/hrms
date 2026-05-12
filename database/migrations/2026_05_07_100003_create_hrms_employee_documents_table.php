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
            $table->foreignId('employee_id')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('document_type', 100);
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->integer('uploaded_by')->nullable()->comment('login.loginId');
            $table->timestamps();

            $table->foreign('uploaded_by')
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
