<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Align hrms_employees HQ tier FK columns with hrms_employee_postings naming:
 * orgSectionId → directorId
 * orgSubSection1Id → deputyDirectorId
 * orgSubSection2Id → assistantDirectorId
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        // Drop FKs first (MySQL cannot rename columns that still have foreign keys).
        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'orgSectionId')
                && ! Schema::hasColumn('hrms_employees', 'directorId')) {
                try {
                    $table->dropForeign(['orgSectionId']);
                } catch (\Throwable) {
                }
            }

            if (Schema::hasColumn('hrms_employees', 'orgSubSection1Id')
                && ! Schema::hasColumn('hrms_employees', 'deputyDirectorId')) {
                try {
                    $table->dropForeign(['orgSubSection1Id']);
                } catch (\Throwable) {
                }
            }

            if (Schema::hasColumn('hrms_employees', 'orgSubSection2Id')
                && ! Schema::hasColumn('hrms_employees', 'assistantDirectorId')) {
                try {
                    $table->dropForeign(['orgSubSection2Id']);
                } catch (\Throwable) {
                }
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'orgSectionId')
                && ! Schema::hasColumn('hrms_employees', 'directorId')) {
                $table->renameColumn('orgSectionId', 'directorId');
            }

            if (Schema::hasColumn('hrms_employees', 'orgSubSection1Id')
                && ! Schema::hasColumn('hrms_employees', 'deputyDirectorId')) {
                $table->renameColumn('orgSubSection1Id', 'deputyDirectorId');
            }

            if (Schema::hasColumn('hrms_employees', 'orgSubSection2Id')
                && ! Schema::hasColumn('hrms_employees', 'assistantDirectorId')) {
                $table->renameColumn('orgSubSection2Id', 'assistantDirectorId');
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'directorId')) {
                $table->foreign('directorId')
                    ->references('id')
                    ->on('hrms_org_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (Schema::hasColumn('hrms_employees', 'deputyDirectorId')) {
                $table->foreign('deputyDirectorId')
                    ->references('id')
                    ->on('hrms_org_deputy_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (Schema::hasColumn('hrms_employees', 'assistantDirectorId')) {
                $table->foreign('assistantDirectorId')
                    ->references('id')
                    ->on('hrms_org_assistant_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'directorId')
                && ! Schema::hasColumn('hrms_employees', 'orgSectionId')) {
                try {
                    $table->dropForeign(['directorId']);
                } catch (\Throwable) {
                }
            }

            if (Schema::hasColumn('hrms_employees', 'deputyDirectorId')
                && ! Schema::hasColumn('hrms_employees', 'orgSubSection1Id')) {
                try {
                    $table->dropForeign(['deputyDirectorId']);
                } catch (\Throwable) {
                }
            }

            if (Schema::hasColumn('hrms_employees', 'assistantDirectorId')
                && ! Schema::hasColumn('hrms_employees', 'orgSubSection2Id')) {
                try {
                    $table->dropForeign(['assistantDirectorId']);
                } catch (\Throwable) {
                }
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'directorId')
                && ! Schema::hasColumn('hrms_employees', 'orgSectionId')) {
                $table->renameColumn('directorId', 'orgSectionId');
            }

            if (Schema::hasColumn('hrms_employees', 'deputyDirectorId')
                && ! Schema::hasColumn('hrms_employees', 'orgSubSection1Id')) {
                $table->renameColumn('deputyDirectorId', 'orgSubSection1Id');
            }

            if (Schema::hasColumn('hrms_employees', 'assistantDirectorId')
                && ! Schema::hasColumn('hrms_employees', 'orgSubSection2Id')) {
                $table->renameColumn('assistantDirectorId', 'orgSubSection2Id');
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'orgSectionId')) {
                $table->foreign('orgSectionId')
                    ->references('id')
                    ->on('hrms_org_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (Schema::hasColumn('hrms_employees', 'orgSubSection1Id')) {
                $table->foreign('orgSubSection1Id')
                    ->references('id')
                    ->on('hrms_org_deputy_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (Schema::hasColumn('hrms_employees', 'orgSubSection2Id')) {
                $table->foreign('orgSubSection2Id')
                    ->references('id')
                    ->on('hrms_org_assistant_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }
};
