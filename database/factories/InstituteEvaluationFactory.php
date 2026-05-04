<?php

namespace Database\Factories;

use App\Models\InstituteEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\InstituteEvaluation>
 */
class InstituteEvaluationFactory extends Factory
{
    protected $model = InstituteEvaluation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rubricId' => \App\Models\EvaluationRubric::factory(),
            'instituteId' => \App\Models\Institute::factory(),  // Foreign key to tbl_institute.instituteId
            'applicationId' => \App\Models\InstituteApplication::factory(),
            'visitId' => null,
            'evaluatorUserId' => null,
            'assessorUserId' => null,
            'convenorUserId' => null,
            'status' => InstituteEvaluation::STATUS_DRAFT,
            // DB schema defaults these to 0 (NOT NULL), so keep factories compatible with fresh migrations.
            'totalMarks' => 0,
            'maxTotalMarks' => 0,
            'grade' => null,
            'recommendation' => 'pending',
            'computedAt' => null,
            'submittedAt' => null,
            'assessorSubmittedAt' => null,
            'convenorSubmittedAt' => null,
            'lockedAt' => null,
        ];
    }
}
