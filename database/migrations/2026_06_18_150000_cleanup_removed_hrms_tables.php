<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const REMOVED_TABLES = [
        'hrms_interviews',
        'hrms_job_applications',
        'hrms_candidates',
        'hrms_employee_onboarding',
        'hrms_onboarding_tasks',
        'hrms_contracts',
        'hrms_appointment_modes',
        'hrms_deputation_periods',
        'hrms_requisitions',
        'hrms_training_enrollments',
        'hrms_training_sessions',
        'hrms_training_programs',
        'hrms_training_courses',
        'hrms_employee_training_records',
        'hrms_projects',
        'hrms_performance_feedback',
        'hrms_performance_goals',
        'hrms_performance_reviews',
        'hrms_performence_feedback',
        'hrms_performence_goals',
        'hrms_performence_review',
        'hrms_external_depts',
        // Do not drop shared platform refs (e.g. tbl_ref_gender) — other systems FK to them.
    ];

    public function up(): void
    {
        foreach (self::REMOVED_TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        //
    }
};
