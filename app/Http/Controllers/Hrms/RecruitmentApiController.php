<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Models\HrmsJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Validation\Rule;

class RecruitmentApiController extends BaseController
{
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

        $job->applications()->delete();
        $job->delete();

        return response()->json(['ok' => true]);
    }
}
