<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Scope sanctioned-strength catalog rows by employment type (and project for Contract).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                $table->unsignedBigInteger('employeeTypeId')->nullable()->after('id');
            }
            if (! Schema::hasColumn('hrms_sanctioned_strengths', 'projectId')) {
                $table->unsignedBigInteger('projectId')->nullable()->after('employeeTypeId');
            }
        });

        $regularTypeId = null;
        if (Schema::hasTable('hrms_employee_types')) {
            $regularTypeId = DB::table('hrms_employee_types')
                ->where('code', 'regular')
                ->value('id');
        }

        if ($regularTypeId !== null) {
            DB::table('hrms_sanctioned_strengths')
                ->whereNull('employeeTypeId')
                ->update(['employeeTypeId' => (int) $regularTypeId]);
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                try {
                    $table->foreign('employeeTypeId', 'hrms_ss_employee_type_fk')
                        ->references('id')
                        ->on('hrms_employee_types')
                        ->cascadeOnUpdate()
                        ->restrictOnDelete();
                } catch (\Throwable) {
                    // FK may already exist on re-run.
                }
            }

            if (Schema::hasColumn('hrms_sanctioned_strengths', 'projectId')
                && Schema::hasTable('hrms_projects')
            ) {
                try {
                    $table->foreign('projectId', 'hrms_ss_project_fk')
                        ->references('id')
                        ->on('hrms_projects')
                        ->cascadeOnUpdate()
                        ->restrictOnDelete();
                } catch (\Throwable) {
                    // FK may already exist on re-run.
                }
            }

            // Uniqueness for (type + designation [+ project]) is enforced in app validation:
            // MySQL treats NULL projectId as distinct in UNIQUE indexes.
            try {
                $table->index(
                    ['employeeTypeId', 'designationId', 'projectId'],
                    'hrms_ss_type_designation_project_idx'
                );
            } catch (\Throwable) {
                // Index may already exist on re-run.
            }

            try {
                $table->index(
                    ['employeeTypeId', 'status', 'sortOrder'],
                    'hrms_ss_type_status_sort_idx'
                );
            } catch (\Throwable) {
                // Index may already exist on re-run.
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            try {
                $table->dropForeign('hrms_ss_employee_type_fk');
            } catch (\Throwable) {
            }
            try {
                $table->dropForeign('hrms_ss_project_fk');
            } catch (\Throwable) {
            }
            try {
                $table->dropIndex('hrms_ss_type_designation_project_idx');
            } catch (\Throwable) {
            }
            try {
                $table->dropIndex('hrms_ss_type_status_sort_idx');
            } catch (\Throwable) {
            }

            $drop = [];
            if (Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                $drop[] = 'employeeTypeId';
            }
            if (Schema::hasColumn('hrms_sanctioned_strengths', 'projectId')) {
                $drop[] = 'projectId';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
