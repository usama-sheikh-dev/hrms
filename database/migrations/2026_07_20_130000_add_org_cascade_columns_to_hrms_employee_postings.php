<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employee_postings', 'orgHeadId')) {
                $table->foreignId('orgHeadId')
                    ->nullable()
                    ->after('designationId')
                    ->constrained('hrms_org_heads')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'orgRegionalOfficeId')) {
                $table->foreignId('orgRegionalOfficeId')
                    ->nullable()
                    ->after('orgHeadId')
                    ->constrained('hrms_org_regional_offices')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'orgSubOfficeId')) {
                $table->foreignId('orgSubOfficeId')
                    ->nullable()
                    ->after('orgRegionalOfficeId')
                    ->constrained('hrms_org_sub_offices')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'orgWingId')) {
                $table->foreignId('orgWingId')
                    ->nullable()
                    ->after('orgSubOfficeId')
                    ->constrained('hrms_org_wings')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'orgSubSection1Id')) {
                $table->foreignId('orgSubSection1Id')
                    ->nullable()
                    ->after('orgSectionId')
                    ->constrained('hrms_org_section_1')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'orgSubSection2Id')) {
                $table->foreignId('orgSubSection2Id')
                    ->nullable()
                    ->after('orgSubSection1Id')
                    ->constrained('hrms_org_section_2')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            foreach ([
                'orgHeadId',
                'orgRegionalOfficeId',
                'orgSubOfficeId',
                'orgWingId',
                'orgSubSection1Id',
                'orgSubSection2Id',
            ] as $column) {
                if (Schema::hasColumn('hrms_employee_postings', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
        });
    }
};
