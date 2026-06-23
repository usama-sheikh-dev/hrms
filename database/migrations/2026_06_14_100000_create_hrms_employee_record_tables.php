<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            Schema::create('hrms_employee_disciplinary_actions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->string('actionType', 100);
                $table->date('incidentDate')->nullable();
                $table->date('actionDate')->nullable();
                $table->string('orderReference', 150)->nullable();
                $table->string('severity', 50)->nullable();
                $table->text('description')->nullable();
                $table->string('status', 50)->default('active');
                $table->text('remarks')->nullable();
                $table->string('documentPath', 500)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_employee_transfers')) {
            Schema::create('hrms_employee_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->string('fromOfficeScope', 50)->nullable();
                $table->string('toOfficeScope', 50)->nullable();
                $table->foreignId('fromOrgHeadId')->nullable()->constrained('hrms_org_heads')->cascadeOnUpdate()->nullOnDelete();
                $table->unsignedBigInteger('fromOrgRegionalOfficeId')->nullable();
                $table->foreignId('fromOrgSubOfficeId')->nullable()->constrained('hrms_org_sub_offices')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('fromOrgWingId')->nullable()->constrained('hrms_org_wings')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('fromOrgSectionId')->nullable()->constrained('hrms_org_sections')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('fromOrgSubSection1Id')->nullable()->constrained('hrms_org_section_1')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('fromOrgSubSection2Id')->nullable()->constrained('hrms_org_section_2')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('toOrgHeadId')->nullable()->constrained('hrms_org_heads')->cascadeOnUpdate()->nullOnDelete();
                $table->unsignedBigInteger('toOrgRegionalOfficeId')->nullable();
                $table->foreignId('toOrgSubOfficeId')->nullable()->constrained('hrms_org_sub_offices')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('toOrgWingId')->nullable()->constrained('hrms_org_wings')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('toOrgSectionId')->nullable()->constrained('hrms_org_sections')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('toOrgSubSection1Id')->nullable()->constrained('hrms_org_section_1')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('toOrgSubSection2Id')->nullable()->constrained('hrms_org_section_2')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('fromDesignationId')
                    ->nullable()
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('toDesignationId')
                    ->nullable()
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('orderNumber', 100)->nullable();
                $table->date('orderDate')->nullable();
                $table->date('effectiveDate')->nullable();
                $table->text('reason')->nullable();
                $table->string('status', 50)->default('pending');
                $table->text('remarks')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_transfers');
        Schema::dropIfExists('hrms_employee_disciplinary_actions');
    }
};
