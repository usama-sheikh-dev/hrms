<?php

declare(strict_types=1);

/**
 * Dedicated employee education records (unlinked from documents action).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_educations')) {
            Schema::create('hrms_employee_educations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                // Match hrms_employees.qualificationId / hrms_qualifications.id (signed INT).
                $table->integer('qualificationId')->nullable();
                $table->string('degreeName', 255)->nullable();
                $table->string('specialization', 255)->nullable();
                $table->string('technicalQualification', 500)->nullable();
                $table->timestamp('createdAt')->nullable();
                $table->timestamp('updatedAt')->nullable();

                $table->index(['employeeId']);
                $table->index(['qualificationId']);
            });
        }

        $this->migrateLegacyEmployeeEducationFields();
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_educations');
    }

    private function migrateLegacyEmployeeEducationFields(): void
    {
        if (
            ! Schema::hasTable('hrms_employees')
            || ! Schema::hasTable('hrms_employee_educations')
        ) {
            return;
        }

        $existingEmployeeIds = DB::table('hrms_employee_educations')
            ->pluck('employeeId')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $query = DB::table('hrms_employees')->orderBy('id');

        $query->where(function ($q): void {
            if (Schema::hasColumn('hrms_employees', 'qualificationId')) {
                $q->orWhereNotNull('qualificationId');
            }
            if (Schema::hasColumn('hrms_employees', 'degreeName')) {
                $q->orWhere(function ($inner): void {
                    $inner->whereNotNull('degreeName')->where('degreeName', '!=', '');
                });
            }
            if (Schema::hasColumn('hrms_employees', 'specialization')) {
                $q->orWhere(function ($inner): void {
                    $inner->whereNotNull('specialization')->where('specialization', '!=', '');
                });
            }
            if (Schema::hasColumn('hrms_employees', 'technicalQualification')) {
                $q->orWhere(function ($inner): void {
                    $inner->whereNotNull('technicalQualification')->where('technicalQualification', '!=', '');
                });
            }
        });

        $now = now();

        foreach ($query->get() as $row) {
            $employeeId = (int) $row->id;
            if (in_array($employeeId, $existingEmployeeIds, true)) {
                continue;
            }

            DB::table('hrms_employee_educations')->insert([
                'employeeId' => $employeeId,
                'qualificationId' => $row->qualificationId ?? null,
                'degreeName' => filled($row->degreeName ?? null) ? (string) $row->degreeName : null,
                'specialization' => filled($row->specialization ?? null) ? (string) $row->specialization : null,
                'technicalQualification' => filled($row->technicalQualification ?? null)
                    ? (string) $row->technicalQualification
                    : null,
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        }
    }
};
