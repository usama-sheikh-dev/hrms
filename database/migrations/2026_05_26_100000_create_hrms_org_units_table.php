<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_org_units', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->enum('level', ['head', 'wing', 'section', 'sub_section_1', 'sub_section_2']);
            $table->string('name', 150);
            $table->string('code', 40);
            $table->foreignId('parentId')
                ->nullable()
                ->constrained('hrms_org_units')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('legacyDepartmentId')
                ->nullable()
                ->constrained('hrms_departments')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->boolean('isFixed')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['level', 'code']);
            $table->index(['parentId', 'level', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_org_units');
    }
};
