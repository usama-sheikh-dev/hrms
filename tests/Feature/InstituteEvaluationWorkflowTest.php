<?php

namespace Tests\Feature;

use App\Models\EvaluationRubric;
use App\Models\EvaluationSection;
use App\Models\EvaluationCriterion;
use App\Models\InstituteEvaluation;
use App\Models\InstituteApplication;
use App\Models\Institute;
use App\Models\User;
use App\Services\InstituteEvaluationWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstituteEvaluationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected InstituteEvaluationWorkflowService $workflowService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workflowService = app(InstituteEvaluationWorkflowService::class);
    }

    /**
     * Test assessor can submit draft evaluation.
     */
    public function test_assessor_can_submit_draft_evaluation(): void
    {
        $assessor = $this->createAssessorUser();
        $evaluation = $this->createDraftEvaluation($assessor);

        $result = $this->workflowService->submitAsAssessor($evaluation, $assessor);

        $this->assertTrue($result['success']);
        $evaluation->refresh();
        $this->assertEquals(InstituteEvaluation::STATUS_ASSESSOR_SUBMITTED, $evaluation->status);
        $this->assertEquals($assessor->id, $evaluation->assessorUserId);
        $this->assertNotNull($evaluation->assessorSubmittedAt);
    }

    /**
     * Test convenor can submit assessor-submitted evaluation.
     */
    public function test_convenor_can_submit_assessor_submitted_evaluation(): void
    {
        $assessor = $this->createAssessorUser();
        $convenor = $this->createConvenorUser();
        $evaluation = $this->createDraftEvaluation($assessor);
        
        // First, assessor submits
        $this->workflowService->submitAsAssessor($evaluation, $assessor);
        $evaluation->refresh();

        // Then, convenor submits
        $result = $this->workflowService->submitAsConvenor($evaluation, $convenor);

        $this->assertTrue($result['success']);
        $evaluation->refresh();
        $this->assertEquals(InstituteEvaluation::STATUS_CONVENOR_SUBMITTED, $evaluation->status);
        $this->assertEquals($convenor->id, $evaluation->convenorUserId);
        $this->assertNotNull($evaluation->convenorSubmittedAt);
    }

    /**
     * Test admin can lock evaluation.
     */
    public function test_admin_can_lock_evaluation(): void
    {
        $admin = $this->createAdminUser();
        $evaluation = $this->createDraftEvaluation();

        $result = $this->workflowService->lock($evaluation, $admin);

        $this->assertTrue($result['success']);
        $evaluation->refresh();
        $this->assertEquals(InstituteEvaluation::STATUS_LOCKED, $evaluation->status);
        $this->assertNotNull($evaluation->lockedAt);
    }

    /**
     * Test assessor cannot submit non-draft evaluation.
     */
    public function test_assessor_cannot_submit_non_draft_evaluation(): void
    {
        $assessor = $this->createAssessorUser();
        $evaluation = $this->createDraftEvaluation($assessor);
        
        // Submit once
        $this->workflowService->submitAsAssessor($evaluation, $assessor);
        $evaluation->refresh();

        // Try to submit again (should fail)
        $result = $this->workflowService->submitAsAssessor($evaluation, $assessor);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('permission', strtolower($result['message']));
    }

    /**
     * Test convenor cannot submit draft evaluation (must be assessor_submitted first).
     */
    public function test_convenor_cannot_submit_draft_evaluation(): void
    {
        $convenor = $this->createConvenorUser();
        $evaluation = $this->createDraftEvaluation();

        $result = $this->workflowService->submitAsConvenor($evaluation, $convenor);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('permission', strtolower($result['message']));
    }

    /**
     * Test locked evaluation cannot be edited.
     */
    public function test_locked_evaluation_cannot_be_edited(): void
    {
        $admin = $this->createAdminUser();
        $evaluation = $this->createDraftEvaluation();
        
        // Lock the evaluation
        $this->workflowService->lock($evaluation, $admin);
        $evaluation->refresh();

        // Try to edit (should fail)
        $canEdit = $this->workflowService->canEdit($admin, $evaluation);

        $this->assertFalse($canEdit);
    }

    /**
     * Test admin can reopen locked evaluation.
     */
    public function test_admin_can_reopen_locked_evaluation(): void
    {
        $admin = $this->createAdminUser();
        $evaluation = $this->createDraftEvaluation();
        
        // Lock first
        $this->workflowService->lock($evaluation, $admin);
        $evaluation->refresh();
        $this->assertTrue($evaluation->isLocked());

        // Reopen (reopen is a model method)
        $this->assertTrue($evaluation->reopen());
        $evaluation->refresh();
        $this->assertEquals(InstituteEvaluation::STATUS_DRAFT, $evaluation->status);
        $this->assertNull($evaluation->lockedAt);
    }

    /**
     * Test assessor can only edit draft evaluations.
     */
    public function test_assessor_can_only_edit_draft_evaluations(): void
    {
        $assessor = $this->createAssessorUser();
        $evaluation = $this->createDraftEvaluation($assessor);

        // Draft - can edit
        $this->assertTrue($this->workflowService->canEdit($assessor, $evaluation));

        // Submit as assessor - cannot edit
        $this->workflowService->submitAsAssessor($evaluation, $assessor);
        $evaluation->refresh();
        $this->assertFalse($this->workflowService->canEdit($assessor, $evaluation));
    }

    /**
     * Test convenor can edit draft and assessor_submitted evaluations.
     */
    public function test_convenor_can_edit_draft_and_assessor_submitted(): void
    {
        $assessor = $this->createAssessorUser();
        $convenor = $this->createConvenorUser();
        $evaluation = $this->createDraftEvaluation($assessor);
        $evaluation->update(['convenorUserId' => $convenor->id]);

        // Draft - can edit
        $this->assertTrue($this->workflowService->canEdit($convenor, $evaluation));

        // Assessor submitted - can edit
        $this->workflowService->submitAsAssessor($evaluation, $assessor);
        $evaluation->refresh();
        $this->assertTrue($this->workflowService->canEdit($convenor, $evaluation));

        // Convenor submitted - cannot edit
        $this->workflowService->submitAsConvenor($evaluation, $convenor);
        $evaluation->refresh();
        $this->assertFalse($this->workflowService->canEdit($convenor, $evaluation));
    }

    /**
     * Helper: Create an admin user.
     */
    protected function createAdminUser(): User
    {
        return User::factory()->create([
            'super' => 1,
        ]);
    }

    /**
     * Helper: Create a convenor user.
     */
    protected function createConvenorUser(): User
    {
        $user = User::factory()->create([
            'super' => 2,
        ]);
        
        // Ensure role exists before assigning
        $role = \App\Models\Role::firstOrCreate(['name' => 'convenor'], ['guard_name' => 'web']);
        $user->assignRole($role);
        return $user;
    }

    /**
     * Helper: Create an assessor user.
     */
    protected function createAssessorUser(): User
    {
        $user = User::factory()->create([
            'super' => 3,
        ]);
        
        // Ensure role exists before assigning
        $role = \App\Models\Role::firstOrCreate(['name' => 'assessor'], ['guard_name' => 'web']);
        $user->assignRole($role);
        return $user;
    }

    /**
     * Helper: Create a draft evaluation.
     */
    protected function createDraftEvaluation(?User $assessor = null): InstituteEvaluation
    {
        $rubric = EvaluationRubric::factory()->create(['isActive' => true]);
        $section = EvaluationSection::factory()->create([
            'rubricId' => $rubric->id,
            'isScored' => true,
        ]);
        
        // Create a criterion with options
        $criterion = EvaluationCriterion::factory()->create([
            'sectionId' => $section->id,
            'scoringType' => 'select',
            'maxMarks' => 10,
        ]);

        $institute = Institute::factory()->create();
        $application = InstituteApplication::factory()->create([
            'instituteId' => $institute->id,
            'instituteUserId' => $institute->uid,
        ]);

        return InstituteEvaluation::factory()->create([
            'rubricId' => $rubric->id,
            'instituteId' => $institute->id,
            'applicationId' => $application->id,
            'assessorUserId' => $assessor?->id,
            'status' => InstituteEvaluation::STATUS_DRAFT,
        ]);
    }
}

