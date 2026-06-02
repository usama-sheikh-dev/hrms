<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NAVTTC HQ organogram as separate relational tables (Head → Wing → Section → DD → AD).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_org_heads', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->boolean('isFixed')->default(true);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique('code');
        });

        Schema::create('hrms_org_wings', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->foreignId('headId')
                ->constrained('hrms_org_heads')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 150);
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

            $table->unique(['headId', 'code']);
            $table->index(['headId', 'status']);
        });

        Schema::create('hrms_org_sections', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->foreignId('wingId')
                ->constrained('hrms_org_wings')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->boolean('isFixed')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['wingId', 'code']);
            $table->index(['wingId', 'status']);
        });

        Schema::create('hrms_org_section_1', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->foreignId('sectionId')
                ->constrained('hrms_org_sections')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->boolean('isFixed')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['sectionId', 'code']);
            $table->index(['sectionId', 'status']);
        });

        Schema::create('hrms_org_section_2', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->foreignId('section1Id')
                ->constrained('hrms_org_section_1')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->boolean('isFixed')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['section1Id', 'code']);
            $table->index(['section1Id', 'status']);
        });

        /** Maps legacy unified hrms_org_units.id → tier row (for Filament / imports). */
        Schema::create('hrms_org_unit_tier_map', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('orgUnitId')->unique();
            $table->enum('level', ['head', 'wing', 'section', 'sub_section_1', 'sub_section_2']);
            $table->unsignedBigInteger('tierId');
            $table->timestamp('createdAt')->useCurrent();

            $table->index(['level', 'tierId']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_org_unit_tier_map');
        Schema::dropIfExists('hrms_org_section_2');
        Schema::dropIfExists('hrms_org_section_1');
        Schema::dropIfExists('hrms_org_sections');
        Schema::dropIfExists('hrms_org_wings');
        Schema::dropIfExists('hrms_org_heads');
    }
};
