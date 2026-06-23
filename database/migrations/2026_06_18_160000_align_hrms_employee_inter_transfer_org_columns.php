<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_transfers')) {
            return;
        }

        if (Schema::hasColumn('hrms_employee_transfers', 'fromRegionalOfficeId')
            && ! Schema::hasColumn('hrms_employee_transfers', 'fromOrgRegionalOfficeId')) {
            Schema::table('hrms_employee_transfers', function (Blueprint $table): void {
                $table->renameColumn('fromRegionalOfficeId', 'fromOrgRegionalOfficeId');
            });
        }

        if (Schema::hasColumn('hrms_employee_transfers', 'toRegionalOfficeId')
            && ! Schema::hasColumn('hrms_employee_transfers', 'toOrgRegionalOfficeId')) {
            Schema::table('hrms_employee_transfers', function (Blueprint $table): void {
                $table->renameColumn('toRegionalOfficeId', 'toOrgRegionalOfficeId');
            });
        }

        Schema::table('hrms_employee_transfers', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_transfers', 'fromOfficeScope')) {
                $table->string('fromOfficeScope', 50)->nullable()->after('employeeId');
            }
            if (! Schema::hasColumn('hrms_employee_transfers', 'toOfficeScope')) {
                $table->string('toOfficeScope', 50)->nullable()->after('fromOfficeScope');
            }
        });

        $this->addNullableOrgForeign('fromOrgHeadId', 'hrms_org_heads');
        $this->addNullableOrgForeign('fromOrgSubOfficeId', 'hrms_org_sub_offices');
        $this->addNullableOrgForeign('fromOrgWingId', 'hrms_org_wings');
        $this->addNullableOrgForeign('fromOrgSectionId', 'hrms_org_sections');
        $this->addNullableOrgForeign('fromOrgSubSection1Id', 'hrms_org_section_1');
        $this->addNullableOrgForeign('fromOrgSubSection2Id', 'hrms_org_section_2');
        $this->addNullableOrgForeign('toOrgHeadId', 'hrms_org_heads');
        $this->addNullableOrgForeign('toOrgSubOfficeId', 'hrms_org_sub_offices');
        $this->addNullableOrgForeign('toOrgWingId', 'hrms_org_wings');
        $this->addNullableOrgForeign('toOrgSectionId', 'hrms_org_sections');
        $this->addNullableOrgForeign('toOrgSubSection1Id', 'hrms_org_section_1');
        $this->addNullableOrgForeign('toOrgSubSection2Id', 'hrms_org_section_2');
    }

    public function down(): void
    {
        //
    }

    private function addNullableOrgForeign(string $column, string $table): void
    {
        if (! Schema::hasTable($table) || Schema::hasColumn('hrms_employee_transfers', $column)) {
            return;
        }

        Schema::table('hrms_employee_transfers', function (Blueprint $blueprint) use ($column, $table): void {
            $blueprint->foreignId($column)
                ->nullable()
                ->constrained($table)
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }
};
