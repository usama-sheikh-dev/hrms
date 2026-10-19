<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        if (! Schema::hasTable('hrms_job_appointment_modes') || ! Schema::hasTable('hrms_job_experience_levels')) {
            return;
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_jobs', 'appointmentModeId')) {
                $table->foreignId('appointmentModeId')
                    ->nullable()
                    ->after('location')
                    ->constrained('hrms_job_appointment_modes')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_jobs', 'experienceLevelId')) {
                $table->foreignId('experienceLevelId')
                    ->nullable()
                    ->after('appointmentModeId')
                    ->constrained('hrms_job_experience_levels')
                    ->nullOnDelete();
            }
        });

        $this->backfillAppointmentModes();
        $this->backfillExperienceLevels();

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_jobs', 'employmentType')) {
                $table->dropColumn('employmentType');
            }
            if (Schema::hasColumn('hrms_jobs', 'experienceLevel')) {
                $table->dropColumn('experienceLevel');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_jobs', 'employmentType')) {
                $table->string('employmentType', 50)->nullable()->after('location');
            }
            if (! Schema::hasColumn('hrms_jobs', 'experienceLevel')) {
                $table->string('experienceLevel', 50)->nullable()->after('employmentType');
            }
        });

        if (Schema::hasColumn('hrms_jobs', 'appointmentModeId') && Schema::hasColumn('hrms_jobs', 'employmentType')) {
            DB::table('hrms_jobs as j')
                ->join('hrms_job_appointment_modes as m', 'm.id', '=', 'j.appointmentModeId')
                ->update(['j.employmentType' => DB::raw('m.name')]);
        }

        if (Schema::hasColumn('hrms_jobs', 'experienceLevelId') && Schema::hasColumn('hrms_jobs', 'experienceLevel')) {
            DB::table('hrms_jobs as j')
                ->join('hrms_job_experience_levels as l', 'l.id', '=', 'j.experienceLevelId')
                ->update(['j.experienceLevel' => DB::raw('l.name')]);
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_jobs', 'appointmentModeId')) {
                $table->dropConstrainedForeignId('appointmentModeId');
            }
            if (Schema::hasColumn('hrms_jobs', 'experienceLevelId')) {
                $table->dropConstrainedForeignId('experienceLevelId');
            }
        });
    }

    private function backfillAppointmentModes(): void
    {
        if (! Schema::hasColumn('hrms_jobs', 'employmentType') || ! Schema::hasColumn('hrms_jobs', 'appointmentModeId')) {
            return;
        }

        $names = DB::table('hrms_jobs')
            ->whereNotNull('employmentType')
            ->where('employmentType', '!=', '')
            ->distinct()
            ->pluck('employmentType');

        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $id = DB::table('hrms_job_appointment_modes')->where('name', $name)->value('id');
            if ($id === null) {
                $id = DB::table('hrms_job_appointment_modes')->insertGetId([
                    'name' => $name,
                    'sortOrder' => (int) (DB::table('hrms_job_appointment_modes')->max('sortOrder') ?? 0) + 1,
                    'status' => 'active',
                    'createdAt' => now(),
                    'updatedAt' => now(),
                ]);
            }

            DB::table('hrms_jobs')
                ->where('employmentType', $name)
                ->whereNull('appointmentModeId')
                ->update(['appointmentModeId' => $id]);
        }
    }

    private function backfillExperienceLevels(): void
    {
        if (! Schema::hasColumn('hrms_jobs', 'experienceLevel') || ! Schema::hasColumn('hrms_jobs', 'experienceLevelId')) {
            return;
        }

        $names = DB::table('hrms_jobs')
            ->whereNotNull('experienceLevel')
            ->where('experienceLevel', '!=', '')
            ->distinct()
            ->pluck('experienceLevel');

        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $id = DB::table('hrms_job_experience_levels')->where('name', $name)->value('id');
            if ($id === null) {
                $id = DB::table('hrms_job_experience_levels')->insertGetId([
                    'name' => $name,
                    'sortOrder' => (int) (DB::table('hrms_job_experience_levels')->max('sortOrder') ?? 0) + 1,
                    'status' => 'active',
                    'createdAt' => now(),
                    'updatedAt' => now(),
                ]);
            }

            DB::table('hrms_jobs')
                ->where('experienceLevel', $name)
                ->whereNull('experienceLevelId')
                ->update(['experienceLevelId' => $id]);
        }
    }
};
