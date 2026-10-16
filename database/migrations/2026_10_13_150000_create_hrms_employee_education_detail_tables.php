<?php

declare(strict_types=1);

/**
 * Multiple specializations and technical qualifications/courses per education record.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_education_specializations')) {
            Schema::create('hrms_employee_education_specializations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('educationId');
                $table->string('name', 255);
                $table->unsignedSmallInteger('sortOrder')->default(0);
                $table->timestamp('createdAt')->nullable();
                $table->timestamp('updatedAt')->nullable();

                $table->foreign('educationId', 'hrms_edu_spec_edu_fk')
                    ->references('id')
                    ->on('hrms_employee_educations')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->index(['educationId', 'sortOrder'], 'hrms_edu_spec_edu_sort_idx');
            });
        }

        if (! Schema::hasTable('hrms_employee_education_technical_qualifications')) {
            Schema::create('hrms_employee_education_technical_qualifications', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('educationId');
                $table->string('name', 500);
                $table->unsignedSmallInteger('sortOrder')->default(0);
                $table->timestamp('createdAt')->nullable();
                $table->timestamp('updatedAt')->nullable();

                $table->foreign('educationId', 'hrms_edu_tech_edu_fk')
                    ->references('id')
                    ->on('hrms_employee_educations')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->index(['educationId', 'sortOrder'], 'hrms_edu_tech_edu_sort_idx');
            });
        }

        $this->backfillFromLegacyColumns();
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_education_technical_qualifications');
        Schema::dropIfExists('hrms_employee_education_specializations');
    }

    private function backfillFromLegacyColumns(): void
    {
        if (! Schema::hasTable('hrms_employee_educations')) {
            return;
        }

        $now = now();

        if (Schema::hasTable('hrms_employee_education_specializations')) {
            $existingEducationIds = DB::table('hrms_employee_education_specializations')
                ->distinct()
                ->pluck('educationId')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $rows = DB::table('hrms_employee_educations')
                ->whereNotNull('specialization')
                ->where('specialization', '!=', '')
                ->orderBy('id')
                ->get(['id', 'specialization']);

            foreach ($rows as $row) {
                $educationId = (int) $row->id;
                if (in_array($educationId, $existingEducationIds, true)) {
                    continue;
                }

                DB::table('hrms_employee_education_specializations')->insert([
                    'educationId' => $educationId,
                    'name' => (string) $row->specialization,
                    'sortOrder' => 0,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]);
            }
        }

        if (Schema::hasTable('hrms_employee_education_technical_qualifications')) {
            $existingEducationIds = DB::table('hrms_employee_education_technical_qualifications')
                ->distinct()
                ->pluck('educationId')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $rows = DB::table('hrms_employee_educations')
                ->whereNotNull('technicalQualification')
                ->where('technicalQualification', '!=', '')
                ->orderBy('id')
                ->get(['id', 'technicalQualification']);

            foreach ($rows as $row) {
                $educationId = (int) $row->id;
                if (in_array($educationId, $existingEducationIds, true)) {
                    continue;
                }

                DB::table('hrms_employee_education_technical_qualifications')->insert([
                    'educationId' => $educationId,
                    'name' => (string) $row->technicalQualification,
                    'sortOrder' => 0,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]);
            }
        }
    }
};
