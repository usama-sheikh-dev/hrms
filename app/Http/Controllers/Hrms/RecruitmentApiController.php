<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Models\HrmsCandidate;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeOnboarding;
use App\Models\HrmsInterview;
use App\Models\HrmsJob;
use App\Models\HrmsJobApplication;
use App\Services\Hrms\HrmsCandidateToEmployeeConversionService;
use App\Services\Hrms\HrmsRecruitmentInterviewService;
use App\Support\Hrms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class RecruitmentApiController extends BaseController
{
    public function __construct(
        private readonly HrmsRecruitmentInterviewService $interviewSlots,
        private readonly HrmsCandidateToEmployeeConversionService $conversion,
    ) {}

    // --- Jobs ---

    public function jobsIndex(Request $request): JsonResponse
    {
        $query = HrmsJob::query()->with(['department', 'postedByUser']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        if ($request->filled('department_id')) {
            $query->where('departmentId', (int) $request->query('department_id'));
        }

        if ($request->filled('q')) {
            $q = '%'.str_replace(['%', '_'], ['\\%', '\\_'], (string) $request->query('q')).'%';
            $query->where(function ($w) use ($q): void {
                $w->where('title', 'LIKE', $q)
                    ->orWhere('description', 'LIKE', $q)
                    ->orWhere('requirements', 'LIKE', $q);
            });
        }

        $perPage = min(max((int) $request->query('per_page', 30), 1), 100);

        return response()->json($query->orderByDesc('updatedAt')->paginate($perPage));
    }

    public function jobsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'department_id' => ['required', 'integer', 'exists:hrms_departments,id'],
            'description' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'experience_level' => ['nullable', 'string', 'max:50'],
            'positions_count' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'status' => ['nullable', Rule::in(HrmsJob::STATUSES)],
        ]);

        $job = new HrmsJob;
        $job->title = $validated['title'];
        $job->departmentId = (int) $validated['department_id'];
        $job->description = $validated['description'] ?? null;
        $job->requirements = $validated['requirements'] ?? null;
        $job->experienceLevel = $validated['experience_level'] ?? null;
        $job->positionsCount = (int) ($validated['positions_count'] ?? 1);
        $job->status = $validated['status'] ?? 'draft';
        $job->postedBy = (int) $request->user()->getAuthIdentifier();
        $job->save();

        $job->load(['department', 'postedByUser']);

        return response()->json($job, 201);
    }

    public function jobsShow(int $id): JsonResponse
    {
        $job = HrmsJob::query()->with(['department', 'postedByUser'])->findOrFail($id);

        return response()->json($job);
    }

    public function jobsUpdate(Request $request, int $id): JsonResponse
    {
        $job = HrmsJob::query()->findOrFail($id);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:150'],
            'department_id' => ['sometimes', 'integer', 'exists:hrms_departments,id'],
            'description' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'experience_level' => ['nullable', 'string', 'max:50'],
            'positions_count' => ['sometimes', 'integer', 'min:1', 'max:9999'],
            'status' => ['sometimes', Rule::in(HrmsJob::STATUSES)],
        ]);

        if (array_key_exists('title', $validated)) {
            $job->title = $validated['title'];
        }
        if (array_key_exists('department_id', $validated)) {
            $job->departmentId = (int) $validated['department_id'];
        }
        if (array_key_exists('description', $validated)) {
            $job->description = $validated['description'];
        }
        if (array_key_exists('requirements', $validated)) {
            $job->requirements = $validated['requirements'];
        }
        if (array_key_exists('experience_level', $validated)) {
            $job->experienceLevel = $validated['experience_level'];
        }
        if (array_key_exists('positions_count', $validated)) {
            $job->positionsCount = (int) $validated['positions_count'];
        }
        if (array_key_exists('status', $validated)) {
            $job->status = $validated['status'];
        }

        $job->save();
        $job->load(['department', 'postedByUser']);

        return response()->json($job);
    }

    public function jobsUpdateStatus(Request $request, int $id): JsonResponse
    {
        $job = HrmsJob::query()->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', Rule::in(HrmsJob::STATUSES)],
        ]);

        $job->status = $validated['status'];
        $job->save();
        $job->load(['department', 'postedByUser']);

        return response()->json($job);
    }

    public function jobsDestroy(int $id): JsonResponse
    {
        $job = HrmsJob::query()->findOrFail($id);

        if ($job->applications()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a job that has applications. Close the job or remove applications first.',
            ], 422);
        }

        $job->delete();

        return response()->json(['ok' => true]);
    }

    /** GET /hrms-api/jobs/{id}/applications — grouped by pipeline stage */
    public function jobApplicationsPipeline(int $id): JsonResponse
    {
        $job = HrmsJob::query()->findOrFail($id);

        $rows = HrmsJobApplication::query()
            ->where('jobId', $job->id)
            ->with(['candidate', 'interviews' => fn ($q) => $q->orderByDesc('scheduledAt')])
            ->orderByDesc('appliedAt')
            ->get();

        $grouped = [];
        foreach (HrmsJobApplication::STAGES as $stage) {
            $grouped[$stage] = [];
        }
        foreach ($rows as $row) {
            $stage = in_array($row->stage, HrmsJobApplication::STAGES, true) ? $row->stage : 'applied';
            $grouped[$stage][] = $row;
        }

        return response()->json([
            'job' => $job->load('department'),
            'stages' => $grouped,
        ]);
    }

    // --- Candidates ---

    public function candidatesIndex(Request $request): JsonResponse
    {
        $query = HrmsCandidate::query();

        if ($request->filled('q')) {
            $q = '%'.str_replace(['%', '_'], ['\\%', '\\_'], (string) $request->query('q')).'%';
            $query->where(function ($w) use ($q): void {
                $w->where('name', 'LIKE', $q)
                    ->orWhere('email', 'LIKE', $q)
                    ->orWhere('phone', 'LIKE', $q);
            });
        }

        $perPage = min(max((int) $request->query('per_page', 30), 1), 100);

        return response()->json($query->orderByDesc('createdAt')->paginate($perPage));
    }

    public function candidatesStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'string', 'max:150', 'email'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $c = HrmsCandidate::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        return response()->json($c, 201);
    }

    public function candidatesShow(int $id): JsonResponse
    {
        $c = HrmsCandidate::query()->with('applications.job')->findOrFail($id);

        return response()->json($c);
    }

    public function candidatesUpdate(Request $request, int $id): JsonResponse
    {
        $c = HrmsCandidate::query()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'email' => ['nullable', 'string', 'max:150', 'email'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $c->fill($validated);
        $c->save();

        return response()->json($c);
    }

    public function candidatesUploadResume(Request $request, int $id): JsonResponse
    {
        $c = HrmsCandidate::query()->findOrFail($id);

        $request->validate([
            'resume' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx'],
        ]);

        if ($c->resumePath) {
            Storage::disk('public')->delete($c->resumePath);
        }

        $path = $request->file('resume')->store('hrms/recruitment/resumes', 'public');
        $c->resumePath = $path;
        $c->save();

        return response()->json([
            'id' => $c->id,
            'resumePath' => $c->resumePath,
            'url' => asset('storage/'.$c->resumePath),
        ]);
    }

    public function candidatesDestroy(int $id): JsonResponse
    {
        $c = HrmsCandidate::query()->findOrFail($id);

        DB::transaction(function () use ($c): void {
            if ($c->resumePath) {
                Storage::disk('public')->delete($c->resumePath);
            }
            $c->delete();
        });

        return response()->json(['ok' => true]);
    }

    // --- Applications ---

    public function applicationsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'candidate_id' => ['required', 'integer', 'exists:hrms_candidates,id'],
            'job_id' => ['required', 'integer', 'exists:hrms_jobs,id'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $app = HrmsJobApplication::query()->create([
                'candidateId' => (int) $validated['candidate_id'],
                'jobId' => (int) $validated['job_id'],
                'stage' => 'applied',
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json(['message' => 'This candidate has already applied to this job.'], 422);
            }
            throw $e;
        }

        $app->load(['candidate', 'job']);

        return response()->json($app, 201);
    }

    public function applicationsUpdateStage(Request $request, int $id): JsonResponse
    {
        $app = HrmsJobApplication::query()->with(['candidate', 'job'])->findOrFail($id);

        if ($app->convertedEmployeeId !== null) {
            return response()->json(['message' => 'This application was converted to an employee; stage cannot be changed.'], 422);
        }

        $validated = $request->validate([
            'stage' => ['required', Rule::in(HrmsJobApplication::STAGES)],
            'notes' => ['nullable', 'string'],
        ]);

        $app->stage = $validated['stage'];
        if (array_key_exists('notes', $validated)) {
            $app->notes = $validated['notes'];
        }
        $app->save();

        return response()->json($app);
    }

    // --- Interviews ---

    public function interviewsIndex(Request $request): JsonResponse
    {
        $query = HrmsInterview::query()->with([
            'application.candidate',
            'application.job',
            'interviewer',
        ]);

        if ($request->filled('interviewer_id')) {
            $query->where('interviewerId', (int) $request->query('interviewer_id'));
        }

        if ($request->filled('application_id')) {
            $query->where('applicationId', (int) $request->query('application_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        if ($request->filled('from')) {
            $query->where('scheduledAt', '>=', (string) $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->where('scheduledAt', '<=', (string) $request->query('to'));
        }

        $perPage = min(max((int) $request->query('per_page', 30), 1), 100);

        return response()->json($query->orderBy('scheduledAt')->paginate($perPage));
    }

    public function interviewsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'application_id' => ['required', 'integer', 'exists:hrms_job_applications,id'],
            'scheduled_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'interviewer_id' => ['required', 'integer', 'exists:hrms_employees,id'],
            'status' => ['nullable', Rule::in(HrmsInterview::STATUSES)],
            'feedback' => ['nullable', 'string'],
            'score' => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        $scheduledAt = \Carbon\Carbon::parse($validated['scheduled_at']);

        try {
            $this->interviewSlots->assertNoInterviewerConflict(
                (int) $validated['interviewer_id'],
                $scheduledAt,
                null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $row = HrmsInterview::query()->create([
            'applicationId' => (int) $validated['application_id'],
            'scheduledAt' => $scheduledAt,
            'location' => $validated['location'] ?? null,
            'interviewerId' => (int) $validated['interviewer_id'],
            'status' => $validated['status'] ?? 'scheduled',
            'feedback' => $validated['feedback'] ?? null,
            'score' => $validated['score'] ?? null,
        ]);

        $row->load(['application.candidate', 'application.job', 'interviewer']);

        return response()->json($row, 201);
    }

    public function interviewsUpdate(Request $request, int $id): JsonResponse
    {
        $row = HrmsInterview::query()->findOrFail($id);

        $validated = $request->validate([
            'scheduled_at' => ['sometimes', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'interviewer_id' => ['sometimes', 'integer', 'exists:hrms_employees,id'],
            'status' => ['sometimes', Rule::in(HrmsInterview::STATUSES)],
            'feedback' => ['nullable', 'string'],
            'score' => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        $interviewerId = array_key_exists('interviewer_id', $validated)
            ? (int) $validated['interviewer_id']
            : (int) $row->interviewerId;

        $scheduledAt = array_key_exists('scheduled_at', $validated)
            ? \Carbon\Carbon::parse($validated['scheduled_at'])
            : $row->scheduledAt;

        $statusAfter = $validated['status'] ?? $row->status;

        if (
            ($statusAfter === 'scheduled')
            && (
                $interviewerId !== (int) $row->interviewerId
                || (array_key_exists('scheduled_at', $validated) && $scheduledAt->ne($row->scheduledAt))
            )
        ) {
            try {
                $this->interviewSlots->assertNoInterviewerConflict($interviewerId, $scheduledAt, (int) $row->id);
            } catch (InvalidArgumentException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        }

        if (array_key_exists('scheduled_at', $validated)) {
            $row->scheduledAt = $scheduledAt;
        }
        if (array_key_exists('location', $validated)) {
            $row->location = $validated['location'];
        }
        if (array_key_exists('interviewer_id', $validated)) {
            $row->interviewerId = $interviewerId;
        }
        if (array_key_exists('status', $validated)) {
            $row->status = $validated['status'];
        }
        if (array_key_exists('feedback', $validated)) {
            $row->feedback = $validated['feedback'];
        }
        if (array_key_exists('score', $validated)) {
            $row->score = $validated['score'];
        }

        $row->save();
        $row->load(['application.candidate', 'application.job', 'interviewer']);

        return response()->json($row);
    }

    /** POST /hrms-api/job-applications/{job_application}/convert (legacy: recruitment/applications/{id}/convert) */
    public function convertApplicationToEmployee(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null
                && Hrms::ability($user, 'recruitment.manage')
                && Hrms::ability($user, 'employee.create'),
            403
        );

        $validated = $request->validate([
            'designation_id' => ['required', 'integer', 'exists:hrms_designations,id'],
            'manager_id' => ['nullable', 'integer', 'exists:hrms_employees,id'],
            'joining_date' => ['required', 'date'],
            'employee_type_id' => ['nullable', 'integer', 'exists:hrms_employee_types,id'],
            'employment_type' => ['required_without:employee_type_id', 'string', 'exists:hrms_employee_types,code'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = $this->conversion->convertFromApplication($id, [
                'designation_id' => (int) $validated['designation_id'],
                'manager_id' => $validated['manager_id'] ?? null,
                'joining_date' => $validated['joining_date'],
                'employee_type_id' => $validated['employee_type_id'] ?? null,
                'employment_type' => $validated['employment_type'] ?? null,
                'password' => $validated['password'] ?? null,
                'first_name' => $validated['first_name'] ?? null,
                'last_name' => $validated['last_name'] ?? null,
            ], (int) $user->getAuthIdentifier());
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $emp = $result['employee'];
        $usr = $result['user'];

        return response()->json([
            'employee_id' => $emp->id,
            'user_id' => $usr->getKey(),
            'temporary_password' => $result['temporary_password'],
            'email' => $emp->email,
        ], 201);
    }

    /** GET /hrms-api/employees/{employeeId}/onboarding */
    public function employeeOnboardingIndex(Request $request, int $employeeId): JsonResponse
    {
        abort_unless(
            $request->user() !== null && Hrms::ability($request->user(), 'employee.view'),
            403
        );

        HrmsEmployee::query()->findOrFail($employeeId);

        $rows = HrmsEmployeeOnboarding::query()
            ->where('employeeId', $employeeId)
            ->with('task')
            ->orderBy('taskId')
            ->get();

        return response()->json([
            'employeeId' => $employeeId,
            'items' => $rows,
        ]);
    }

    /** PATCH /hrms-api/onboarding-items/{id}/complete */
    public function employeeOnboardingComplete(Request $request, int $id): JsonResponse
    {
        abort_unless(
            $request->user() !== null && Hrms::ability($request->user(), 'employee.update'),
            403
        );

        $row = HrmsEmployeeOnboarding::query()->with('task')->findOrFail($id);

        if ($row->status === 'completed') {
            return response()->json($row);
        }

        $row->status = 'completed';
        $row->completedBy = (int) $request->user()->getAuthIdentifier();
        $row->completedAt = now();
        $row->save();

        return response()->json($row->fresh(['task']));
    }
}
