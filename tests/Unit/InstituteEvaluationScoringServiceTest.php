<?php

namespace Tests\Unit;

use App\Models\EvaluationRubric;
use App\Models\EvaluationSection;
use App\Models\EvaluationCriterion;
use App\Models\EvaluationCriterionOption;
use App\Models\InstituteEvaluation;
use App\Models\InstituteEvaluationScore;
use App\Models\InstituteApplication;
use App\Models\Institute;
use App\Models\RegRegistrationDocuments;
use App\Models\ClassroomDetail;
use App\Models\LabsWorkshopDetail;
use App\Services\InstituteEvaluationScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class InstituteEvaluationScoringServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InstituteEvaluationScoringService $scoringService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scoringService = app(InstituteEvaluationScoringService::class);
    }

    /**
     * Test grade calculation with configured grade bands.
     */
    public function test_grade_calculation_with_grade_bands(): void
    {
        $rubric = $this->createRubricWithGradeBands();
        
        // Test grade A (85-100)
        $this->assertEquals('A', $rubric->calculateGrade(90));
        $this->assertEquals('A', $rubric->calculateGrade(85));
        $this->assertEquals('A', $rubric->calculateGrade(100));
        
        // Test grade B (75-84)
        $this->assertEquals('B', $rubric->calculateGrade(80));
        $this->assertEquals('B', $rubric->calculateGrade(75));
        $this->assertEquals('B', $rubric->calculateGrade(84));
        
        // Test grade C (65-74)
        $this->assertEquals('C', $rubric->calculateGrade(70));
        $this->assertEquals('C', $rubric->calculateGrade(65));
        $this->assertEquals('C', $rubric->calculateGrade(74));
        
        // Test grade D (50-64)
        $this->assertEquals('D', $rubric->calculateGrade(60));
        $this->assertEquals('D', $rubric->calculateGrade(50));
        $this->assertEquals('D', $rubric->calculateGrade(64));
        
        // Test grade F (0-49)
        $this->assertEquals('F', $rubric->calculateGrade(45));
        $this->assertEquals('F', $rubric->calculateGrade(0));
        $this->assertEquals('F', $rubric->calculateGrade(49));
    }

    /**
     * Test recommendation determination based on minimum marks.
     */
    public function test_recommendation_determination(): void
    {
        $rubric = $this->createRubricWithGradeBands();
        $rubric->update(['recommendedMinMarks' => 50]);
        
        // Above threshold - recommended
        $this->assertEquals('recommended', $rubric->determineRecommendation(60));
        $this->assertEquals('recommended', $rubric->determineRecommendation(50));
        
        // Below threshold - not recommended
        $this->assertEquals('not_recommended', $rubric->determineRecommendation(49));
        $this->assertEquals('not_recommended', $rubric->determineRecommendation(0));
    }

    /**
     * Test total marks calculation from criteria scores.
     */
    public function test_total_marks_calculation(): void
    {
        $rubric = $this->createRubricWithGradeBands();
        $section = EvaluationSection::create([
            'rubricId' => $rubric->id,
            'code' => 'B',
            'title' => 'Test Section',
            'displayOrder' => 1,
            'isScored' => true,
        ]);

        // Create criteria with different max marks
        $criterion1 = EvaluationCriterion::create([
            'sectionId' => $section->id,
            'code' => 'B.1',
            'title' => 'Criterion 1',
            'maxMarks' => 10,
            'scoringType' => 'manual',
            'isMandatory' => false,
            'displayOrder' => 1,
        ]);

        $criterion2 = EvaluationCriterion::create([
            'sectionId' => $section->id,
            'code' => 'B.2',
            'title' => 'Criterion 2',
            'maxMarks' => 5,
            'scoringType' => 'manual',
            'isMandatory' => false,
            'displayOrder' => 2,
        ]);

        $user = \App\Models\User::factory()->create();
        $institute = Institute::factory()->create(['uid' => $user->id]);
        $application = InstituteApplication::factory()->create([
            'instituteUserId' => $user->id,
            'instituteId' => $institute->id,
        ]);

        $evaluation = InstituteEvaluation::create([
            'rubricId' => $rubric->id,
            'instituteId' => $institute->id,
            'applicationId' => $application->id,
            'status' => InstituteEvaluation::STATUS_DRAFT,
        ]);

        // Create scores manually
        InstituteEvaluationScore::create([
            'evaluationId' => $evaluation->id,
            'criterionId' => $criterion1->id,
            'scoreAwarded' => 8,
        ]);

        InstituteEvaluationScore::create([
            'evaluationId' => $evaluation->id,
            'criterionId' => $criterion2->id,
            'scoreAwarded' => 3,
        ]);

        // Compute computed-only (should preserve manual rows and only re-total)
        $result = $this->scoringService->computeScores($evaluation, true);

        $this->assertTrue($result['success']);
        $evaluation->refresh();
        $this->assertEquals(11, $evaluation->totalMarks); // 8 + 3
        $this->assertEquals(15, $evaluation->maxTotalMarks); // 10 + 5
    }

    /**
     * Test computed score for B.2 (Classrooms) criterion.
     */
    public function test_computed_classrooms_score(): void
    {
        $rubric = $this->createRubricWithGradeBands();
        $section = EvaluationSection::create([
            'rubricId' => $rubric->id,
            'code' => 'B',
            'title' => 'Infrastructure',
            'displayOrder' => 1,
            'isScored' => true,
        ]);

        $criterion = EvaluationCriterion::create([
            'sectionId' => $section->id,
            'code' => 'B.2',
            'title' => 'Adequacy of Classrooms',
            'maxMarks' => 8,
            'scoringType' => 'computed',
            'isMandatory' => false,
            'dataSource' => json_encode(['model' => 'ClassroomDetail', 'countField' => 'id']),
            'computationRule' => 'Count classrooms: ≥10 rooms → 8, 05–09 → 6, 02–04 → 3, <2 → 0',
            'displayOrder' => 1,
        ]);

        $user = \App\Models\User::factory()->create();
        $institute = Institute::factory()->create(['uid' => $user->id]);
        $application = InstituteApplication::factory()->create([
            'instituteUserId' => $user->id,
            'instituteId' => $institute->id,
        ]);

        // Create 12 classrooms (should get 8 marks)
        for ($i = 0; $i < 12; $i++) {
            ClassroomDetail::create([
                'instituteUserId' => $user->id,
                'instituteId' => $institute->id,
                'classroom_number' => "Room {$i}",
            ]);
        }

        $evaluation = InstituteEvaluation::create([
            'rubricId' => $rubric->id,
            'instituteId' => $institute->id,
            'applicationId' => $application->id,
            'status' => InstituteEvaluation::STATUS_DRAFT,
        ]);

        $result = $this->scoringService->computeScores($evaluation, false);

        $this->assertTrue($result['success']);
        
        $score = InstituteEvaluationScore::where('evaluationId', $evaluation->id)
            ->where('criterionId', $criterion->id)
            ->first();
        
        $this->assertNotNull($score);
        $this->assertEquals(8, $score->scoreAwarded); // ≥10 rooms = 8 marks
    }

    /**
     * Test computed score for B.3 (Labs/Workshops) criterion.
     */
    public function test_computed_labs_workshops_score(): void
    {
        $rubric = $this->createRubricWithGradeBands();
        $section = EvaluationSection::create([
            'rubricId' => $rubric->id,
            'code' => 'B',
            'title' => 'Infrastructure',
            'displayOrder' => 1,
            'isScored' => true,
        ]);

        $criterion = EvaluationCriterion::create([
            'sectionId' => $section->id,
            'code' => 'B.3',
            'title' => 'Adequacy of Workshops & Labs',
            'maxMarks' => 10,
            'scoringType' => 'computed',
            'isMandatory' => false,
            'dataSource' => json_encode(['model' => 'LabsWorkshopDetail', 'countField' => 'id']),
            'computationRule' => 'Count labs/workshops: ≥8 → 10, 05–08 → 8, 02–04 → 5, 01 → 3, None → 0',
            'displayOrder' => 1,
        ]);

        $user = \App\Models\User::factory()->create();
        $institute = Institute::factory()->create(['uid' => $user->id]);
        $application = InstituteApplication::factory()->create([
            'instituteUserId' => $user->id,
            'instituteId' => $institute->id,
        ]);

        // Create 6 labs (should get 8 marks - 05–08 range)
        for ($i = 0; $i < 6; $i++) {
            LabsWorkshopDetail::create([
                'instituteUserId' => $user->id,
                'instituteId' => $institute->id,
                'lab_workshop_no' => "Lab {$i}",
            ]);
        }

        $evaluation = InstituteEvaluation::create([
            'rubricId' => $rubric->id,
            'instituteId' => $institute->id,
            'applicationId' => $application->id,
            'status' => InstituteEvaluation::STATUS_DRAFT,
        ]);

        $result = $this->scoringService->computeScores($evaluation, false);

        $this->assertTrue($result['success']);
        
        $score = InstituteEvaluationScore::where('evaluationId', $evaluation->id)
            ->where('criterionId', $criterion->id)
            ->first();
        
        $this->assertNotNull($score);
        $this->assertEquals(8, $score->scoreAwarded); // 05–08 labs = 8 marks
    }

    /**
     * Test that non-scored sections are excluded from total marks.
     */
    public function test_non_scored_sections_excluded_from_totals(): void
    {
        $rubric = $this->createRubricWithGradeBands();
        
        // Scored section
        $scoredSection = EvaluationSection::create([
            'rubricId' => $rubric->id,
            'code' => 'B',
            'title' => 'Scored Section',
            'displayOrder' => 1,
            'isScored' => true,
        ]);

        $criterion = EvaluationCriterion::create([
            'sectionId' => $scoredSection->id,
            'code' => 'B.1',
            'title' => 'Test Criterion',
            'maxMarks' => 10,
            'scoringType' => 'manual',
            'isMandatory' => false,
            'displayOrder' => 1,
        ]);

        // Non-scored section
        $nonScoredSection = EvaluationSection::create([
            'rubricId' => $rubric->id,
            'code' => 'A',
            'title' => 'Non-Scored Section',
            'displayOrder' => 0,
            'isScored' => false,
        ]);

        $nonScoredCriterion = EvaluationCriterion::create([
            'sectionId' => $nonScoredSection->id,
            'code' => 'A.1',
            'title' => 'Non-Scored Criterion',
            'maxMarks' => 5,
            'scoringType' => 'boolean',
            'isMandatory' => true,
            'displayOrder' => 1,
        ]);

        $user = \App\Models\User::factory()->create();
        $institute = Institute::factory()->create(['uid' => $user->id]);
        $application = InstituteApplication::factory()->create([
            'instituteUserId' => $user->id,
            'instituteId' => $institute->id,
        ]);

        $evaluation = InstituteEvaluation::create([
            'rubricId' => $rubric->id,
            'instituteId' => $institute->id,
            'applicationId' => $application->id,
            'status' => InstituteEvaluation::STATUS_DRAFT,
        ]);

        // Create score only for scored criterion
        InstituteEvaluationScore::create([
            'evaluationId' => $evaluation->id,
            'criterionId' => $criterion->id,
            'scoreAwarded' => 8,
        ]);

        $result = $this->scoringService->computeScores($evaluation, true);

        $this->assertTrue($result['success']);
        $evaluation->refresh();
        
        // Only scored section should count
        $this->assertEquals(8, $evaluation->totalMarks);
        $this->assertEquals(10, $evaluation->maxTotalMarks); // Only scored criterion max marks
    }

    /**
     * Test that locked evaluations cannot be recomputed.
     */
    public function test_locked_evaluation_cannot_be_recomputed(): void
    {
        $rubric = $this->createRubricWithGradeBands();
        $user = \App\Models\User::factory()->create();
        $institute = Institute::factory()->create(['uid' => $user->id]);
        $application = InstituteApplication::factory()->create([
            'instituteUserId' => $user->id,
            'instituteId' => $institute->id,
        ]);

        $evaluation = InstituteEvaluation::create([
            'rubricId' => $rubric->id,
            'instituteId' => $institute->id,
            'applicationId' => $application->id,
            'status' => InstituteEvaluation::STATUS_LOCKED,
        ]);

        $result = $this->scoringService->computeScores($evaluation, false);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('draft', strtolower($result['message']));
    }

    /**
     * Helper: Create a rubric with grade bands.
     */
    protected function createRubricWithGradeBands(): EvaluationRubric
    {
        return EvaluationRubric::create([
            'code' => 'TEST_RUBRIC',
            'name' => 'Test Rubric',
            'version' => '1.0',
            'isActive' => true,
            'effectiveFrom' => now(),
            'gradeBands' => [
                'A' => ['min' => 85, 'max' => 100],
                'B' => ['min' => 75, 'max' => 84],
                'C' => ['min' => 65, 'max' => 74],
                'D' => ['min' => 50, 'max' => 64],
                'F' => ['min' => 0, 'max' => 49],
            ],
            'recommendedMinMarks' => 50,
        ]);
    }
}
