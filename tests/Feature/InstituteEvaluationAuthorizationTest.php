<?php

namespace Tests\Feature;

use App\Models\EvaluationRubric;
use App\Models\EvaluationSection;
use App\Models\EvaluationCriterion;
use App\Models\InstituteEvaluation;
use App\Models\InstituteApplication;
use App\Models\Institute;
use App\Models\InstituteVisit;
use App\Models\User;
use App\Services\InstituteEvaluationWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstituteEvaluationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected InstituteEvaluationWorkflowService $workflowService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workflowService = app(InstituteEvaluationWorkflowService::class);
    }

    /**
     * Test institute user (regular user) cannot view evaluations.
     */
    public function test_institute_user_cannot_view_evaluations(): void
    {
        $instituteUser = User::factory()->create([
            'super' => 0,
        ]);
        $evaluation = $this->createDraftEvaluation();

        $canView = $this->workflowService->canView($instituteUser, $evaluation);

        $this->assertFalse($canView);
    }

    /**
     * Test institute user cannot view marks/grade.
     */
    public function test_institute_user_cannot_view_marks(): void
    {
        $instituteUser = User::factory()->create([
            'super' => 0,
        ]);
        $evaluation = $this->createDraftEvaluation();
        $evaluation->update([
            'totalMarks' => 85,
            'grade' => 'A',
        ]);

        $canView = $this->workflowService->canView($instituteUser, $evaluation);

        $this->assertFalse($canView);
    }

    /**
     * Test institute user cannot edit evaluations.
     */
    public function test_institute_user_cannot_edit_evaluations(): void
    {
        $instituteUser = User::factory()->create([
            'super' => 0,
        ]);
        $evaluation = $this->createDraftEvaluation();

        $canEdit = $this->workflowService->canEdit($instituteUser, $evaluation);

        $this->assertFalse($canEdit);
    }

    /**
     * Test admin can view all evaluations.
     */
    public function test_admin_can_view_all_evaluations(): void
    {
        $admin = $this->createAdminUser();
        $evaluation = $this->createDraftEvaluation();

        $canView = $this->workflowService->canView($admin, $evaluation);

        $this->assertTrue($canView);
    }

    /**
     * Test assessor can only view assigned evaluations.
     */
    public function test_assessor_can_only_view_assigned_evaluations(): void
    {
        $assessor1 = $this->createAssessorUser();
        $assessor2 = $this->createAssessorUser();
        
        $evaluation1 = $this->createDraftEvaluation($assessor1);
        $evaluation2 = $this->createDraftEvaluation($assessor2);

        // Assigned to assessor1 - can view
        $this->assertTrue($this->workflowService->canView($assessor1, $evaluation1));
        
        // Not assigned to assessor1 - cannot view
        $this->assertFalse($this->workflowService->canView($assessor1, $evaluation2));
    }

    /**
     * Test assessor assigned via visit pivot (reg_institute_visit_assessors) can view/edit draft evaluation.
     * This supports the "multiple assessors per visit" requirement.
     */
    public function test_assessor_assigned_via_visit_pivot_can_view_and_edit_draft_evaluation(): void
    {
        $assessor = $this->createAssessorUser();

        // Create a draft evaluation with NO assessorUserId set (matches multi-assessor use case)
        $evaluation = $this->createDraftEvaluation(null);

        // Create a visit linked to this application
        $visit = InstituteVisit::create([
            'institute_id' => $evaluation->instituteId,
            'application_id' => $evaluation->applicationId,
            'convener_id' => null,
            'assessor_id' => null,
            'status' => 'Assigned',
        ]);

        // Link evaluation to visit (so workflow can check visitId path)
        $evaluation->update(['visitId' => $visit->id]);

        // Assign assessor via pivot (multi-assessor)
        $visit->assessors()->attach($assessor->id, [
            'visitDate' => now()->toDateString(),
            'createdAt' => now(),
            'updatedAt' => now(),
        ]);

        $evaluation->refresh();

        $this->assertTrue($this->workflowService->canView($assessor, $evaluation));
        $this->assertTrue($this->workflowService->canEdit($assessor, $evaluation));
        $this->assertTrue($this->workflowService->canSubmitAsAssessor($assessor, $evaluation));
    }

    /**
     * Test convenor can only view assigned evaluations.
     */
    public function test_convenor_can_only_view_assigned_evaluations(): void
    {
        $convenor = $this->createConvenorUser();
        $evaluation = $this->createDraftEvaluation();
        
        // Not assigned - cannot view
        $this->assertFalse($this->workflowService->canView($convenor, $evaluation));

        // Assign via convenorUserId
        $evaluation->update(['convenorUserId' => $convenor->id]);
        $this->assertTrue($this->workflowService->canView($convenor, $evaluation));
    }

    /**
     * Test assessor cannot view locked evaluation marks if not assigned.
     */
    public function test_assessor_cannot_view_unassigned_locked_evaluation(): void
    {
        $assessor1 = $this->createAssessorUser();
        $assessor2 = $this->createAssessorUser();
        $admin = $this->createAdminUser();
        
        $evaluation = $this->createDraftEvaluation($assessor1);
        $evaluation->update([
            'totalMarks' => 90,
            'grade' => 'A',
        ]);
        
        // Lock it
        $this->workflowService->lock($evaluation, $admin);
        $evaluation->refresh();

        // assessor1 (assigned) can view
        $this->assertTrue($this->workflowService->canView($assessor1, $evaluation));
        
        // assessor2 (not assigned) cannot view
        $this->assertFalse($this->workflowService->canView($assessor2, $evaluation));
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

