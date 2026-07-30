<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_designations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->foreignId('departmentId')
                ->constrained('hrms_departments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('level', 50)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_designations');
    }
};
