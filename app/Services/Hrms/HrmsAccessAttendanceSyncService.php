<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Jobs\SyncAccessAttendanceChunkJob;
use App\Models\HrmsAccessSyncHistory;
use App\Models\HrmsAttendance;
use App\Models\HrmsAttendanceType;
use App\Models\HrmsEmployee;
use App\Models\HrmsLeaveRequest;
use App\Models\HrmsLeaveType;
use App\Support\HrmsAttendancePlacement;
use App\Support\HrmsAttendanceStatuses;
use Carbon\Carbon;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Access (att2000) → MySQL attendance/leave sync (HRMS-first badges).
 *
 * First sync = full history via chunked Jobs (badge batches × exclusive months).
 * Later syncs = incremental window (watermark − overlap) chunked by badge only.
 * One parent history row stays running until the Bus batch finishes.
 */
final class HrmsAccessAttendanceSyncService
{
    /**
     * Prepare parent history and dispatch a Bus::batch of chunk Jobs.
     */
    public function startQueuedSync(int $historyId): void
    {
        /** @var HrmsAccessSyncHistory $history */
        $history = HrmsAccessSyncHistory::query()->findOrFail($historyId);

        if (! $history->isRunning()) {
            $this->logSync('warning', 'Orchestrator skipped — history is not running.', [
                'historyId' => $historyId,
                'status' => $history->status,
            ]);

            return;
        }

        $this->logSync('info', 'Orchestrator started.', [
            'historyId' => $historyId,
            'syncType' => $history->syncType,
        ]);

        try {
            if (! Schema::hasTable('hrms_employees') || ! Schema::hasTable('hrms_attendance')) {
                throw new \RuntimeException('Required HRMS tables are missing.');
            }

            $badgeToEmployee = $this->loadHrmsBadgeMap();
            $history->badgeFilterCount = count($badgeToEmployee);

            $this->logSync('info', 'Loaded HRMS badges.', [
                'historyId' => $historyId,
                'badgeFilterCount' => count($badgeToEmployee),
            ]);

            if ($badgeToEmployee === []) {
                $this->logSync('warning', 'No HRMS employees with bioEmpId — finishing empty sync.', [
                    'historyId' => $historyId,
                ]);
                $this->finalizeHistory($history, [
                    'employeeCount' => 0,
                    'insertedCount' => 0,
                    'updatedCount' => 0,
                    'skippedCount' => 0,
                    'status' => HrmsAccessSyncHistory::STATUS_SUCCESS,
                    'payload' => $this->emptyPayload('incremental'),
                    'errorMessage' => __('No HRMS employees with Employee ID (bioEmpId) found.'),
                ]);

                return;
            }

            $isFull = ! $this->hasCompletedSyncExcluding($historyId);
            $syncType = $isFull ? 'full' : 'incremental';
            $history->syncType = $syncType;

            $leaveClasses = $this->fetchLeaveClasses();
            $accessUsers = $this->fetchAccessUsersByBadges(array_keys($badgeToEmployee));

            $matchedBadges = [];
            $unmatchedWarnings = [];
            $employeesSkeleton = [];

            foreach ($badgeToEmployee as $badge => $employeeMeta) {
                $accessUser = $accessUsers[$badge] ?? null;
                if ($accessUser === null) {
                    $unmatchedWarnings[] = __('Badge :badge not found in Access.', ['badge' => $badge]);

                    continue;
                }

                $matchedBadges[] = $badge;
                $employeesSkeleton[$badge] = [
                    'badgeNumber' => $badge,
                    'accessUserId' => (int) $accessUser['USERID'],
                    'hrmsEmployeeId' => (int) $employeeMeta['id'],
                    'profile' => [
                        'name' => $accessUser['Name'] ?? null,
                        'defaultDeptId' => isset($accessUser['DEFAULTDEPTID']) ? (int) $accessUser['DEFAULTDEPTID'] : null,
                        'ssn' => $accessUser['SSN'] ?? null,
                        'gender' => $accessUser['Gender'] ?? null,
                        'title' => $accessUser['TITLE'] ?? null,
                    ],
                    'attendanceDays' => [],
                    'leaves' => [],
                ];
            }

            if ($unmatchedWarnings !== []) {
                $this->logSync('warning', 'Some HRMS badges were not found in Access.', [
                    'historyId' => $historyId,
                    'unmatchedCount' => count($unmatchedWarnings),
                    'sample' => array_slice($unmatchedWarnings, 0, 10),
                ]);
            }

            $this->logSync('info', 'Access user match complete.', [
                'historyId' => $historyId,
                'syncType' => $syncType,
                'matchedBadges' => count($matchedBadges),
                'unmatchedBadges' => count($unmatchedWarnings),
            ]);

            $dateWindows = $this->buildDateWindows($isFull);
            $badgeChunks = array_values(array_chunk(
                $matchedBadges,
                max(1, (int) config('hrms_access_sync.badge_chunk_size', 40))
            ));

            if ($badgeChunks === [] || $dateWindows === []) {
                $this->logSync('warning', 'No chunk jobs to dispatch — finishing without batch.', [
                    'historyId' => $historyId,
                    'matchedBadges' => count($matchedBadges),
                    'dateWindows' => count($dateWindows),
                ]);
                $this->finalizeHistory($history, [
                    'employeeCount' => 0,
                    'insertedCount' => 0,
                    'updatedCount' => count($unmatchedWarnings),
                    'skippedCount' => count($unmatchedWarnings),
                    'status' => $unmatchedWarnings === []
                        ? HrmsAccessSyncHistory::STATUS_SUCCESS
                        : HrmsAccessSyncHistory::STATUS_PARTIAL,
                    'payload' => $this->emptyPayload($syncType),
                    'errorMessage' => $unmatchedWarnings === []
                        ? __('No Access users matched HRMS badges.')
                        : implode(' ', array_slice($unmatchedWarnings, 0, 20)),
                ]);

                return;
            }

            $chunkDefs = [];
            $index = 0;
            foreach ($dateWindows as $window) {
                foreach ($badgeChunks as $badges) {
                    $chunkDefs[] = [
                        'index' => $index,
                        'badges' => $badges,
                        'fromInclusive' => $window['fromInclusive'],
                        'toExclusive' => $window['toExclusive'],
                    ];
                    $index++;
                }
            }

            $fromLabel = $dateWindows[0]['fromInclusive'] ?? null;
            $toLabel = $dateWindows[array_key_last($dateWindows)]['toExclusive'] ?? null;

            $payload = [
                'exportedAt' => now()->toIso8601String(),
                'syncType' => $syncType,
                'from' => $fromLabel,
                'toExclusive' => $toLabel,
                'punchesOmitted' => true,
                'chunking' => [
                    'badgeChunkSize' => (int) config('hrms_access_sync.badge_chunk_size', 40),
                    'byMonth' => $isFull && (bool) config('hrms_access_sync.chunk_by_month', true),
                    'dateWindowCount' => count($dateWindows),
                    'badgeChunkCount' => count($badgeChunks),
                    'chunkTotal' => count($chunkDefs),
                ],
                'lookups' => [
                    'leaveClasses' => array_values(array_map(
                        static fn (array $row): array => [
                            'leaveId' => (int) $row['LeaveId'],
                            'leaveName' => (string) ($row['LeaveName'] ?? ''),
                        ],
                        $leaveClasses
                    )),
                    'departments' => [],
                    'holidays' => [],
                ],
                'employees' => $employeesSkeleton,
                'chunkSummaries' => [],
            ];

            $history->payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $history->employeeCount = count($matchedBadges);
            $history->insertedCount = 0;
            $history->updatedCount = 0;
            $history->skippedCount = count($unmatchedWarnings);
            $history->chunkTotal = count($chunkDefs);
            $history->chunkCompleted = 0;
            $history->errorMessage = $unmatchedWarnings === []
                ? null
                : implode(' ', array_slice(array_values(array_unique($unmatchedWarnings)), 0, 20));
            $history->save();

            $queue = (string) config('hrms_access_sync.queue', 'default');
            $jobs = [];
            foreach ($chunkDefs as $def) {
                $jobs[] = (new SyncAccessAttendanceChunkJob(
                    historyId: $historyId,
                    badges: $this->normalizeBadgeList($def['badges']),
                    fromInclusive: $def['fromInclusive'],
                    toExclusive: $def['toExclusive'],
                    chunkIndex: $def['index'],
                ))->onQueue($queue);
            }

            $batch = Bus::batch($jobs)
                ->name('hrms-access-sync-'.$historyId)
                ->allowFailures()
                ->onQueue($queue)
                ->finally(function (Batch $batch) use ($historyId): void {
                    app(self::class)->finalizeBatch($historyId, $batch);
                })
                ->dispatch();

            $history->batchId = $batch->id;
            $history->save();

            $this->logSync('info', 'Chunk batch dispatched.', [
                'historyId' => $historyId,
                'batchId' => $batch->id,
                'syncType' => $syncType,
                'chunkTotal' => count($chunkDefs),
                'dateWindowCount' => count($dateWindows),
                'badgeChunkCount' => count($badgeChunks),
                'from' => $fromLabel,
                'toExclusive' => $toLabel,
                'queue' => $queue,
            ]);
        } catch (Throwable $e) {
            $this->logSync('error', 'Orchestrator failed.', [
                'historyId' => $historyId,
                'message' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            $history->refresh();
            $this->finalizeHistory($history, [
                'employeeCount' => (int) ($history->employeeCount ?? 0),
                'insertedCount' => (int) ($history->insertedCount ?? 0),
                'updatedCount' => (int) ($history->updatedCount ?? 0),
                'skippedCount' => (int) ($history->skippedCount ?? 0),
                'status' => HrmsAccessSyncHistory::STATUS_FAILED,
                'payload' => null,
                'errorMessage' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Process one badge × date-window chunk and merge results into the parent history.
     *
     * @param  list<string>  $badges
     */
    public function processChunk(
        int $historyId,
        array $badges,
        ?string $fromInclusive,
        ?string $toExclusive,
        int $chunkIndex,
    ): void {
        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $warnings = [];

        $this->logSync('info', 'Chunk started.', [
            'historyId' => $historyId,
            'chunkIndex' => $chunkIndex,
            'badgeCount' => count($badges),
            'fromInclusive' => $fromInclusive,
            'toExclusive' => $toExclusive,
        ]);

        try {
            /** @var HrmsAccessSyncHistory $history */
            $history = HrmsAccessSyncHistory::query()->findOrFail($historyId);
            if (! $history->isRunning()) {
                $this->logSync('warning', 'Chunk skipped — history is not running.', [
                    'historyId' => $historyId,
                    'chunkIndex' => $chunkIndex,
                    'status' => $history->status,
                ]);

                return;
            }

            // Badges may arrive as int after queue JSON decode — force strings first.
            $badges = $this->normalizeBadgeList($badges);

            $badgeToEmployee = $this->loadHrmsBadgeMapForBadges($badges);
            $leaveClasses = $this->leaveClassesFromHistoryPayload($history)
                ?: $this->fetchLeaveClasses();
            $leaveTypeIdByAccessName = $this->buildLeaveTypeIdMap($leaveClasses);
            $accessUsers = $this->fetchAccessUsersByBadges($badges);

            $from = $fromInclusive ? Carbon::parse($fromInclusive) : null;
            $to = $toExclusive ? Carbon::parse($toExclusive) : null;

            $payloadEmployees = [];
            $matchedAccessUserIds = [];

            foreach ($badges as $badge) {
                $accessUser = $accessUsers[$badge] ?? null;
                $employeeMeta = $badgeToEmployee[$badge] ?? null;
                if ($accessUser === null || $employeeMeta === null) {
                    $skipped++;

                    continue;
                }

                $accessUserId = (int) $accessUser['USERID'];
                $matchedAccessUserIds[$accessUserId] = $badge;
                $payloadEmployees[$badge] = [
                    'badgeNumber' => $badge,
                    'accessUserId' => $accessUserId,
                    'hrmsEmployeeId' => (int) $employeeMeta['id'],
                    'profile' => [
                        'name' => $accessUser['Name'] ?? null,
                        'defaultDeptId' => isset($accessUser['DEFAULTDEPTID']) ? (int) $accessUser['DEFAULTDEPTID'] : null,
                        'ssn' => $accessUser['SSN'] ?? null,
                        'gender' => $accessUser['Gender'] ?? null,
                        'title' => $accessUser['TITLE'] ?? null,
                    ],
                    'attendanceDays' => [],
                    'leaves' => [],
                ];
            }

            if ($matchedAccessUserIds !== []) {
                $punchesByUser = $this->fetchPunches(array_keys($matchedAccessUserIds), $from, $to);
                $leavesByUser = $this->fetchLeaves(array_keys($matchedAccessUserIds), $from, $to);

                foreach ($matchedAccessUserIds as $accessUserId => $badge) {
                    $punches = $punchesByUser[$accessUserId] ?? [];
                    $payloadEmployees[$badge]['attendanceDays'] = $this->aggregateAttendanceDays($punches);

                    $leaveRows = $leavesByUser[$accessUserId] ?? [];
                    foreach ($leaveRows as &$leaveRow) {
                        $classId = (int) ($leaveRow['leaveClassId'] ?? 0);
                        $leaveRow['leaveClassName'] = $leaveClasses[$classId]['LeaveName']
                            ?? ($leaveRow['leaveClassName'] ?? null);
                    }
                    unset($leaveRow);
                    $payloadEmployees[$badge]['leaves'] = $leaveRows;
                }
            }

            foreach ($payloadEmployees as $badge => $employeePayload) {
                $employeeId = (int) ($employeePayload['hrmsEmployeeId'] ?? 0);
                $employee = $employeeId > 0 ? HrmsEmployee::query()->find($employeeId) : null;
                if (! $employee) {
                    $warnings[] = __('HRMS employee missing for badge :badge.', ['badge' => $badge]);
                    $skipped++;

                    continue;
                }

                foreach ($employeePayload['attendanceDays'] as $day) {
                    $result = $this->upsertAttendanceDay($employee, $day);
                    if ($result === 'inserted') {
                        $inserted++;
                    } elseif ($result === 'updated') {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                }

                foreach ($employeePayload['leaves'] as $leave) {
                    $mapResult = $this->upsertLeave($employeeId, $leave, $leaveTypeIdByAccessName, $warnings);
                    if ($mapResult === 'inserted') {
                        $inserted++;
                    } elseif ($mapResult === 'updated') {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                }
            }

            $this->mergeChunkIntoHistory(
                $historyId,
                $chunkIndex,
                $payloadEmployees,
                $inserted,
                $updated,
                $skipped,
                $warnings,
                $fromInclusive,
                $toExclusive,
                null,
            );

            if ($warnings !== []) {
                $this->logSync('warning', 'Chunk finished with warnings.', [
                    'historyId' => $historyId,
                    'chunkIndex' => $chunkIndex,
                    'inserted' => $inserted,
                    'updated' => $updated,
                    'skipped' => $skipped,
                    'warnings' => array_slice(array_values(array_unique($warnings)), 0, 10),
                ]);
            } else {
                $this->logSync('info', 'Chunk finished.', [
                    'historyId' => $historyId,
                    'chunkIndex' => $chunkIndex,
                    'badgeCount' => count($badges),
                    'matchedEmployees' => count($payloadEmployees),
                    'inserted' => $inserted,
                    'updated' => $updated,
                    'skipped' => $skipped,
                ]);
            }
        } catch (Throwable $e) {
            $this->logSync('error', 'Chunk failed.', [
                'historyId' => $historyId,
                'chunkIndex' => $chunkIndex,
                'fromInclusive' => $fromInclusive,
                'toExclusive' => $toExclusive,
                'message' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            $this->mergeChunkIntoHistory(
                $historyId,
                $chunkIndex,
                [],
                $inserted,
                $updated,
                $skipped,
                $warnings,
                $fromInclusive,
                $toExclusive,
                $e->getMessage(),
            );

            throw $e;
        }
    }

    /**
     * Close the parent history when the Bus batch finishes.
     */
    public function finalizeBatch(int $historyId, Batch $batch): void
    {
        /** @var HrmsAccessSyncHistory|null $history */
        $history = HrmsAccessSyncHistory::query()->find($historyId);
        if (! $history || ! $history->isRunning()) {
            $this->logSync('warning', 'Batch finalize skipped — history missing or not running.', [
                'historyId' => $historyId,
                'batchId' => $batch->id,
                'status' => $history?->status,
            ]);

            return;
        }

        $history->chunkCompleted = max(
            (int) $history->chunkCompleted,
            (int) $batch->totalJobs - (int) $batch->pendingJobs
        );

        $hasWarnings = filled($history->errorMessage);
        $hasFailures = (int) $batch->failedJobs > 0;

        if ((int) $batch->totalJobs > 0 && (int) $batch->failedJobs === (int) $batch->totalJobs) {
            $status = HrmsAccessSyncHistory::STATUS_FAILED;
            if (! filled($history->errorMessage)) {
                $history->errorMessage = __('All Access sync chunks failed.');
            }
        } elseif ($hasFailures || $hasWarnings) {
            $status = HrmsAccessSyncHistory::STATUS_PARTIAL;
        } else {
            $status = HrmsAccessSyncHistory::STATUS_SUCCESS;
        }

        $history->status = $status;
        $history->syncedAt = now();
        $history->save();

        $level = match ($status) {
            HrmsAccessSyncHistory::STATUS_FAILED => 'error',
            HrmsAccessSyncHistory::STATUS_PARTIAL => 'warning',
            default => 'info',
        };

        $this->logSync($level, 'Batch finished — parent history closed.', [
            'historyId' => $historyId,
            'batchId' => $batch->id,
            'status' => $status,
            'syncType' => $history->syncType,
            'employeeCount' => (int) $history->employeeCount,
            'insertedCount' => (int) $history->insertedCount,
            'updatedCount' => (int) $history->updatedCount,
            'skippedCount' => (int) $history->skippedCount,
            'chunkTotal' => (int) $history->chunkTotal,
            'chunkCompleted' => (int) $history->chunkCompleted,
            'batchTotalJobs' => (int) $batch->totalJobs,
            'batchFailedJobs' => (int) $batch->failedJobs,
            'errorMessage' => $history->errorMessage,
        ]);
    }

    /**
     * @return list<array{fromInclusive: ?string, toExclusive: ?string}>
     */
    private function buildDateWindows(bool $isFull): array
    {
        if (! $isFull) {
            $from = $this->resolveIncrementalFromDateTime();

            return [[
                'fromInclusive' => $from->format('Y-m-d H:i:s'),
                'toExclusive' => null,
            ]];
        }

        $start = $this->detectAccessEarliestBound()
            ?? Carbon::parse((string) config('hrms_access_sync.full_sync_fallback_start', '2010-01-01'))->startOfDay();

        $start = $start->copy()->startOfMonth();
        $endExclusive = now()->copy()->addMonthNoOverflow()->startOfMonth();

        $chunkByMonth = (bool) config('hrms_access_sync.chunk_by_month', true);
        if (! $chunkByMonth) {
            return [[
                'fromInclusive' => $start->format('Y-m-d H:i:s'),
                'toExclusive' => $endExclusive->format('Y-m-d H:i:s'),
            ]];
        }

        $windows = [];
        $cursor = $start->copy();
        while ($cursor->lt($endExclusive)) {
            $next = $cursor->copy()->addMonthNoOverflow();
            $windows[] = [
                'fromInclusive' => $cursor->format('Y-m-d H:i:s'),
                'toExclusive' => $next->format('Y-m-d H:i:s'),
            ];
            $cursor = $next;
        }

        return $windows;
    }

    private function resolveIncrementalFromDateTime(): Carbon
    {
        $overlap = max(0, (int) config('hrms_access_sync.overlap_days', 2));

        $last = HrmsAccessSyncHistory::query()
            ->whereIn('status', [
                HrmsAccessSyncHistory::STATUS_SUCCESS,
                HrmsAccessSyncHistory::STATUS_PARTIAL,
            ])
            ->orderByDesc('id')
            ->first();

        if ($last?->syncedAt) {
            return $last->syncedAt->copy()->subDays($overlap)->startOfDay();
        }

        // Completed history without syncedAt (data anomaly): use full-sync fallback start.
        return Carbon::parse((string) config('hrms_access_sync.full_sync_fallback_start', '2010-01-01'))
            ->startOfDay();
    }

    private function hasCompletedSyncExcluding(int $excludeHistoryId): bool
    {
        return HrmsAccessSyncHistory::query()
            ->where('id', '!=', $excludeHistoryId)
            ->whereIn('status', [
                HrmsAccessSyncHistory::STATUS_SUCCESS,
                HrmsAccessSyncHistory::STATUS_PARTIAL,
            ])
            ->exists();
    }

    private function detectAccessEarliestBound(): ?Carbon
    {
        $candidates = [];

        try {
            $rows = $this->accessSelect('SELECT MIN(CHECKTIME) AS minVal FROM CHECKINOUT', []);
            $raw = $rows[0]->minVal ?? null;
            if ($raw) {
                $candidates[] = Carbon::parse((string) $raw)->startOfDay();
            }
        } catch (Throwable) {
            // Access may be empty or unreachable for MIN — fallback used by caller.
        }

        try {
            $rows = $this->accessSelect('SELECT MIN(STARTSPECDAY) AS minVal FROM USER_SPEDAY', []);
            $raw = $rows[0]->minVal ?? null;
            if ($raw) {
                $candidates[] = Carbon::parse((string) $raw)->startOfDay();
            }
        } catch (Throwable) {
            // optional
        }

        if ($candidates === []) {
            return null;
        }

        usort(
            $candidates,
            static fn (Carbon $a, Carbon $b): int => $a->getTimestamp() <=> $b->getTimestamp()
        );

        return $candidates[0];
    }

    /**
     * @param  array<string, array<string, mixed>>  $payloadEmployees
     * @param  list<string>  $warnings
     */
    private function mergeChunkIntoHistory(
        int $historyId,
        int $chunkIndex,
        array $payloadEmployees,
        int $inserted,
        int $updated,
        int $skipped,
        array $warnings,
        ?string $fromInclusive,
        ?string $toExclusive,
        ?string $chunkError,
    ): void {
        DB::transaction(function () use (
            $historyId,
            $chunkIndex,
            $payloadEmployees,
            $inserted,
            $updated,
            $skipped,
            $warnings,
            $fromInclusive,
            $toExclusive,
            $chunkError,
        ): void {
            /** @var HrmsAccessSyncHistory|null $history */
            $history = HrmsAccessSyncHistory::query()->whereKey($historyId)->lockForUpdate()->first();
            if (! $history || ! $history->isRunning()) {
                return;
            }

            $payload = [];
            if (filled($history->payloadJson)) {
                $decoded = json_decode((string) $history->payloadJson, true);
                $payload = is_array($decoded) ? $decoded : [];
            }

            if (! isset($payload['employees']) || ! is_array($payload['employees'])) {
                $payload['employees'] = [];
            }
            if (! isset($payload['chunkSummaries']) || ! is_array($payload['chunkSummaries'])) {
                $payload['chunkSummaries'] = [];
            }

            foreach ($payloadEmployees as $badge => $employeePayload) {
                $existing = $payload['employees'][$badge] ?? [];
                $days = array_merge(
                    is_array($existing['attendanceDays'] ?? null) ? $existing['attendanceDays'] : [],
                    is_array($employeePayload['attendanceDays'] ?? null) ? $employeePayload['attendanceDays'] : [],
                );
                $leaves = array_merge(
                    is_array($existing['leaves'] ?? null) ? $existing['leaves'] : [],
                    is_array($employeePayload['leaves'] ?? null) ? $employeePayload['leaves'] : [],
                );

                $payload['employees'][$badge] = [
                    'badgeNumber' => $employeePayload['badgeNumber'] ?? $badge,
                    'accessUserId' => $employeePayload['accessUserId'] ?? ($existing['accessUserId'] ?? null),
                    'hrmsEmployeeId' => $employeePayload['hrmsEmployeeId'] ?? ($existing['hrmsEmployeeId'] ?? null),
                    'profile' => $employeePayload['profile'] ?? ($existing['profile'] ?? []),
                    'attendanceDays' => $this->uniqueAttendanceDays($days),
                    'leaves' => $this->uniqueLeaves($leaves),
                ];
            }

            $payload['chunkSummaries'][] = [
                'index' => $chunkIndex,
                'fromInclusive' => $fromInclusive,
                'toExclusive' => $toExclusive,
                'badgeCount' => count($payloadEmployees),
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => $skipped,
                'error' => $chunkError,
                'warnings' => array_values(array_unique($warnings)),
            ];

            $history->payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $history->insertedCount = (int) $history->insertedCount + $inserted;
            $history->updatedCount = (int) $history->updatedCount + $updated;
            $history->skippedCount = (int) $history->skippedCount + $skipped;
            $history->chunkCompleted = (int) $history->chunkCompleted + 1;

            $allWarnings = [];
            if (filled($history->errorMessage)) {
                $allWarnings[] = (string) $history->errorMessage;
            }
            foreach ($warnings as $warning) {
                $allWarnings[] = $warning;
            }
            if ($chunkError) {
                $allWarnings[] = __('Chunk :n failed: :msg', [
                    'n' => $chunkIndex,
                    'msg' => $chunkError,
                ]);
            }
            $unique = array_values(array_unique(array_filter($allWarnings)));
            $history->errorMessage = $unique === []
                ? null
                : implode(' ', array_slice($unique, 0, 30));

            $history->save();
        });
    }

    /**
     * @param  list<array{date: string, checkInTime: string|null, checkOutTime: string|null}>  $days
     * @return list<array{date: string, checkInTime: string|null, checkOutTime: string|null}>
     */
    private function uniqueAttendanceDays(array $days): array
    {
        $byDate = [];
        foreach ($days as $day) {
            $date = (string) ($day['date'] ?? '');
            if ($date === '') {
                continue;
            }
            $byDate[$date] = $day;
        }
        ksort($byDate);

        return array_values($byDate);
    }

    /**
     * @param  list<array{startDate: string, endDate: string, leaveClassId: int, leaveClassName: ?string, reason: ?string}>  $leaves
     * @return list<array{startDate: string, endDate: string, leaveClassId: int, leaveClassName: ?string, reason: ?string}>
     */
    private function uniqueLeaves(array $leaves): array
    {
        $byKey = [];
        foreach ($leaves as $leave) {
            $key = implode('|', [
                (string) ($leave['startDate'] ?? ''),
                (string) ($leave['endDate'] ?? ''),
                (string) ($leave['leaveClassId'] ?? ''),
            ]);
            $byKey[$key] = $leave;
        }

        return array_values($byKey);
    }

    /**
     * @return array<int, array{LeaveId: int, LeaveName: string}>
     */
    private function leaveClassesFromHistoryPayload(HrmsAccessSyncHistory $history): array
    {
        if (! filled($history->payloadJson)) {
            return [];
        }
        $decoded = json_decode((string) $history->payloadJson, true);
        $rows = $decoded['lookups']['leaveClasses'] ?? null;
        if (! is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            $id = (int) ($row['leaveId'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $out[$id] = [
                'LeaveId' => $id,
                'LeaveName' => trim((string) ($row['leaveName'] ?? '')),
            ];
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPayload(string $syncType): array
    {
        return [
            'exportedAt' => now()->toIso8601String(),
            'syncType' => $syncType,
            'lookups' => ['leaveClasses' => [], 'departments' => [], 'holidays' => []],
            'employees' => (object) [],
            'chunkSummaries' => [],
        ];
    }

    /**
     * @return array<string, array{id: int, fullName: string|null}>
     */
    private function loadHrmsBadgeMap(): array
    {
        $map = [];
        HrmsEmployee::query()
            ->whereNotNull('bioEmpId')
            ->where('bioEmpId', '!=', '')
            ->orderBy('id')
            ->get(['id', 'bioEmpId', 'fullName'])
            ->each(function (HrmsEmployee $employee) use (&$map): void {
                $badge = $this->normalizeBadge((string) $employee->bioEmpId);
                if ($badge === '' || isset($map[$badge])) {
                    return;
                }
                $map[$badge] = [
                    'id' => (int) $employee->id,
                    'fullName' => $employee->fullName,
                ];
            });

        return $map;
    }

    /**
     * @param  list<string>  $badges
     * @return array<string, array{id: int, fullName: string|null}>
     */
    private function loadHrmsBadgeMapForBadges(array $badges): array
    {
        $wanted = [];
        foreach ($badges as $badge) {
            $n = $this->normalizeBadge($badge);
            if ($n !== '') {
                $wanted[$n] = true;
            }
        }
        if ($wanted === []) {
            return [];
        }

        $map = [];
        HrmsEmployee::query()
            ->whereNotNull('bioEmpId')
            ->where('bioEmpId', '!=', '')
            ->whereIn('bioEmpId', array_keys($wanted))
            ->orderBy('id')
            ->get(['id', 'bioEmpId', 'fullName'])
            ->each(function (HrmsEmployee $employee) use (&$map): void {
                $badge = $this->normalizeBadge((string) $employee->bioEmpId);
                if ($badge === '' || isset($map[$badge])) {
                    return;
                }
                $map[$badge] = [
                    'id' => (int) $employee->id,
                    'fullName' => $employee->fullName,
                ];
            });

        return $map;
    }

    /**
     * @param  list<string>  $badges
     * @return array<string, array<string, mixed>>
     */
    private function fetchAccessUsersByBadges(array $badges): array
    {
        $out = [];
        foreach (array_chunk($badges, 40) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT USERID, Badgenumber, Name, DEFAULTDEPTID, SSN, Gender, TITLE
                    FROM USERINFO
                    WHERE Badgenumber IN ({$placeholders})";

            $rows = $this->accessSelect($sql, $chunk);
            foreach ($rows as $row) {
                $badge = $this->normalizeBadge((string) ($row->Badgenumber ?? ''));
                if ($badge === '') {
                    continue;
                }
                $out[$badge] = [
                    'USERID' => (int) ($row->USERID ?? 0),
                    'Badgenumber' => $badge,
                    'Name' => $row->Name ?? null,
                    'DEFAULTDEPTID' => $row->DEFAULTDEPTID ?? null,
                    'SSN' => $row->SSN ?? null,
                    'Gender' => $row->Gender ?? null,
                    'TITLE' => $row->TITLE ?? null,
                ];
            }
        }

        return $out;
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, list<array{checkTime: string, checkType: mixed, verifyCode: mixed, sensorId: mixed, memoinfo: mixed}>>
     */
    private function fetchPunches(array $userIds, ?Carbon $from, ?Carbon $toExclusive): array
    {
        $out = [];

        foreach (array_chunk($userIds, 40) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT USERID, CHECKTIME, CHECKTYPE, VERIFYCODE, SENSORID, Memoinfo
                    FROM CHECKINOUT
                    WHERE USERID IN ({$placeholders})";
            $bindings = $chunk;

            if ($from !== null) {
                $sql .= ' AND CHECKTIME >= ?';
                $bindings[] = $from->format('Y-m-d H:i:s');
            }
            if ($toExclusive !== null) {
                $sql .= ' AND CHECKTIME < ?';
                $bindings[] = $toExclusive->format('Y-m-d H:i:s');
            }

            $rows = $this->accessSelect($sql, $bindings);
            foreach ($rows as $row) {
                $uid = (int) ($row->USERID ?? 0);
                if ($uid <= 0 || empty($row->CHECKTIME)) {
                    continue;
                }
                try {
                    $checkTime = Carbon::parse((string) $row->CHECKTIME)->format('Y-m-d H:i:s');
                } catch (Throwable) {
                    continue;
                }
                $out[$uid][] = [
                    'checkTime' => $checkTime,
                    'checkType' => $row->CHECKTYPE ?? null,
                    'verifyCode' => $row->VERIFYCODE ?? null,
                    'sensorId' => $row->SENSORID ?? null,
                    'memoinfo' => $row->Memoinfo ?? null,
                ];
            }
        }

        return $out;
    }

    /**
     * Leaves overlapping [from, toExclusive). Exclusive end avoids double-counting across month chunks.
     *
     * @param  list<int>  $userIds
     * @return array<int, list<array{startDate: string, endDate: string, leaveClassId: int, leaveClassName: ?string, reason: ?string}>>
     */
    private function fetchLeaves(array $userIds, ?Carbon $from, ?Carbon $toExclusive): array
    {
        $out = [];

        foreach (array_chunk($userIds, 40) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT USERID, STARTSPECDAY, ENDSPECDAY, DATEID, YUANYING, MemoReply
                    FROM USER_SPEDAY
                    WHERE USERID IN ({$placeholders})";
            $bindings = $chunk;

            // Broad fetch; exact overlap filter applied in PHP (Access ODBC date ops are quirky).
            if ($from !== null) {
                $sql .= ' AND (ENDSPECDAY >= ? OR STARTSPECDAY >= ?)';
                $fromDate = $from->format('Y-m-d');
                $bindings[] = $fromDate;
                $bindings[] = $fromDate;
            }
            if ($toExclusive !== null) {
                $sql .= ' AND STARTSPECDAY < ?';
                $bindings[] = $toExclusive->format('Y-m-d');
            }

            $rows = $this->accessSelect($sql, $bindings);
            foreach ($rows as $row) {
                $uid = (int) ($row->USERID ?? 0);
                if ($uid <= 0 || empty($row->STARTSPECDAY)) {
                    continue;
                }
                try {
                    $start = Carbon::parse((string) $row->STARTSPECDAY)->format('Y-m-d');
                    $end = Carbon::parse((string) ($row->ENDSPECDAY ?: $row->STARTSPECDAY))->format('Y-m-d');
                } catch (Throwable) {
                    continue;
                }

                if ($from !== null && $end < $from->format('Y-m-d')) {
                    continue;
                }
                if ($toExclusive !== null && $start >= $toExclusive->format('Y-m-d')) {
                    continue;
                }

                $out[$uid][] = [
                    'startDate' => $start,
                    'endDate' => $end,
                    'leaveClassId' => (int) ($row->DATEID ?? 0),
                    'leaveClassName' => null,
                    'reason' => isset($row->YUANYING) ? (string) $row->YUANYING : null,
                ];
            }
        }

        return $out;
    }

    /**
     * @return array<int, array{LeaveId: int, LeaveName: string}>
     */
    private function fetchLeaveClasses(): array
    {
        $out = [];
        try {
            $rows = $this->accessSelect('SELECT LeaveId, LeaveName FROM LeaveClass', []);
        } catch (Throwable) {
            try {
                $rows = $this->accessSelect('SELECT LeaveId, LeaveName FROM LEAVECLASS', []);
            } catch (Throwable) {
                return [];
            }
        }

        foreach ($rows as $row) {
            $id = (int) ($row->LeaveId ?? 0);
            if ($id <= 0) {
                continue;
            }
            $out[$id] = [
                'LeaveId' => $id,
                'LeaveName' => trim((string) ($row->LeaveName ?? '')),
            ];
        }

        return $out;
    }

    /**
     * @param  list<array{checkTime: string, checkType: mixed, verifyCode: mixed, sensorId: mixed, memoinfo: mixed}>  $punches
     * @return list<array{date: string, checkInTime: string|null, checkOutTime: string|null}>
     */
    private function aggregateAttendanceDays(array $punches): array
    {
        $byDate = [];
        foreach ($punches as $punch) {
            try {
                $dt = Carbon::parse((string) $punch['checkTime']);
            } catch (Throwable) {
                continue;
            }
            $date = $dt->format('Y-m-d');
            $time = $dt->format('H:i:s');
            if (! isset($byDate[$date])) {
                $byDate[$date] = ['times' => []];
            }
            $byDate[$date]['times'][] = $time;
        }

        $days = [];
        foreach ($byDate as $date => $bucket) {
            $times = $bucket['times'];
            sort($times);
            $in = $times[0] ?? null;
            $out = count($times) > 1 ? $times[array_key_last($times)] : null;
            if ($out !== null && $in !== null && $out === $in) {
                $out = null;
            }
            $days[] = [
                'date' => $date,
                'checkInTime' => $in,
                'checkOutTime' => $out,
            ];
        }

        usort($days, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        return $days;
    }

    /**
     * @param  array{date: string, checkInTime: string|null, checkOutTime: string|null}  $day
     * @return 'inserted'|'updated'|'skipped'
     */
    private function upsertAttendanceDay(HrmsEmployee $employee, array $day): string
    {
        $date = (string) $day['date'];
        $checkIn = $this->normalizeTime($day['checkInTime'] ?? null);
        $checkOut = $this->normalizeTime($day['checkOutTime'] ?? null);

        if ($checkIn === null && $checkOut === null) {
            return 'skipped';
        }

        $employee->loadMissing([
            'designation:id,name',
            'orgWing:id,departmentId',
            'orgWing.department:id,name',
            'orgSection:id,departmentId',
            'orgSection.department:id,name',
            'orgRegionalOffice:id,name',
            'orgSubOffice:id,name',
            'orgHead:id,departmentId',
            'orgHead.department:id,name',
            'currentPosting',
        ]);

        $presentTypeId = HrmsAttendanceStatuses::idForName(HrmsAttendanceStatuses::PRESENT)
            ?? HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_PRESENT);

        if ($presentTypeId === null) {
            throw new \RuntimeException('Attendance type "Present" is not configured in hrms_attendance_types.');
        }

        /** @var HrmsAttendance|null $record */
        $record = HrmsAttendance::query()
            ->where('employeeId', $employee->id)
            ->whereDate('attendanceDate', $date)
            ->first();

        $totalHours = null;
        if ($checkIn !== null && $checkOut !== null) {
            try {
                $inAt = Carbon::parse($date.' '.$checkIn);
                $outAt = Carbon::parse($date.' '.$checkOut);
                if ($outAt->lt($inAt)) {
                    $outAt->addDay();
                }
                $totalHours = round($inAt->floatDiffInHours($outAt), 2);
            } catch (Throwable) {
                $totalHours = null;
            }
        }

        $attributes = [
            'employeeId' => (int) $employee->id,
            'employeeName' => (string) ($employee->fullName ?: ''),
            'employeeTitle' => HrmsAttendancePlacement::designationLabel($employee, null) ?: null,
            'wing' => HrmsAttendancePlacement::wingLabel($employee) ?: null,
            'attendanceDate' => $date,
            'checkInTime' => $checkIn,
            'checkOutTime' => $checkOut,
            'totalHours' => $totalHours,
            'attendanceTypeId' => $presentTypeId,
        ];

        if (! $record) {
            HrmsAttendance::query()->create($attributes);

            return 'inserted';
        }

        $sameIn = $this->timesEqual($record->checkInTime, $checkIn);
        $sameOut = $this->timesEqual($record->checkOutTime, $checkOut);
        if ($sameIn && $sameOut) {
            return 'skipped';
        }

        $record->fill($attributes);
        $record->save();

        return 'updated';
    }

    /**
     * @param  array{startDate: string, endDate: string, leaveClassId: int, leaveClassName: ?string, reason: ?string}  $leave
     * @param  array<string, int>  $leaveTypeIdByAccessName
     * @param  list<string>  $warnings
     * @return 'inserted'|'updated'|'skipped'
     */
    private function upsertLeave(int $employeeId, array $leave, array $leaveTypeIdByAccessName, array &$warnings): string
    {
        if (! Schema::hasTable('hrms_leave_requests')) {
            return 'skipped';
        }

        $nameKey = strtolower(trim((string) ($leave['leaveClassName'] ?? '')));
        $leaveTypeId = $leaveTypeIdByAccessName[$nameKey] ?? null;
        if ($leaveTypeId === null || $leaveTypeId <= 0) {
            $warnings[] = __('Unmapped Access leave type ":name".', [
                'name' => $leave['leaveClassName'] ?: ('#'.($leave['leaveClassId'] ?? '')),
            ]);

            return 'skipped';
        }

        try {
            $startC = Carbon::parse((string) $leave['startDate'])->startOfDay();
            $endC = Carbon::parse((string) $leave['endDate'])->startOfDay();
            if ($endC->lt($startC)) {
                $endC = $startC->copy();
            }
            $totalDays = $startC->diffInDays($endC) + 1;
        } catch (Throwable) {
            return 'skipped';
        }

        $reason = isset($leave['reason']) ? trim((string) $leave['reason']) : null;

        /** @var HrmsLeaveRequest|null $existing */
        $existing = HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->where('leaveTypeId', $leaveTypeId)
            ->whereDate('startDate', $startC->format('Y-m-d'))
            ->whereDate('endDate', $endC->format('Y-m-d'))
            ->where('entrySource', 'access')
            ->first();

        if (! $existing) {
            HrmsLeaveRequest::query()->create([
                'employeeId' => $employeeId,
                'leaveTypeId' => $leaveTypeId,
                'startDate' => $startC->format('Y-m-d'),
                'endDate' => $endC->format('Y-m-d'),
                'totalDays' => $totalDays,
                'reason' => $reason !== '' ? $reason : null,
                'status' => 'approved',
                'entrySource' => 'access',
                'recordedByName' => 'Access sync',
                'approvedAt' => now(),
            ]);

            return 'inserted';
        }

        $existingReason = trim((string) ($existing->reason ?? ''));
        $newReason = trim((string) ($reason ?? ''));
        if ($existingReason === $newReason && (int) $existing->totalDays === $totalDays) {
            return 'skipped';
        }

        $existing->reason = $newReason !== '' ? $newReason : null;
        $existing->totalDays = $totalDays;
        $existing->save();

        return 'updated';
    }

    /**
     * @param  array<int, array{LeaveId: int, LeaveName: string}>  $leaveClasses
     * @return array<string, int>
     */
    private function buildLeaveTypeIdMap(array $leaveClasses): array
    {
        $configMap = (array) config('hrms_access_sync.leave_class_map', []);
        $hrmsTypes = HrmsLeaveType::query()->active()->get(['id', 'code', 'name']);

        $byCode = [];
        foreach ($hrmsTypes as $type) {
            $code = strtolower(trim((string) $type->code));
            if ($code !== '') {
                $byCode[$code] = (int) $type->id;
            }
        }

        $out = [];
        foreach ($leaveClasses as $class) {
            $accessName = strtolower(trim((string) ($class['LeaveName'] ?? '')));
            if ($accessName === '') {
                continue;
            }
            $mappedCode = strtolower(trim((string) ($configMap[$accessName] ?? '')));
            if ($mappedCode !== '' && isset($byCode[$mappedCode])) {
                $out[$accessName] = $byCode[$mappedCode];

                continue;
            }
            foreach ($hrmsTypes as $type) {
                if (strtolower(trim((string) $type->name)) === $accessName) {
                    $out[$accessName] = (int) $type->id;
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * @param  array{
     *     employeeCount: int,
     *     insertedCount: int,
     *     updatedCount: int,
     *     skippedCount: int,
     *     status: string,
     *     payload: array<string, mixed>|null,
     *     errorMessage: string|null
     * }  $data
     */
    private function finalizeHistory(HrmsAccessSyncHistory $history, array $data): void
    {
        $history->employeeCount = $data['employeeCount'];
        $history->insertedCount = $data['insertedCount'];
        $history->updatedCount = $data['updatedCount'];
        $history->skippedCount = $data['skippedCount'];
        $history->status = $data['status'];
        $history->errorMessage = $data['errorMessage'];
        $history->syncedAt = now();
        if ($data['payload'] !== null) {
            $history->payloadJson = json_encode($data['payload'], JSON_UNESCAPED_UNICODE);
        }
        $history->save();
    }

    /**
     * @param  list<mixed>  $bindings
     * @return list<object>
     */
    private function accessSelect(string $sql, array $bindings): array
    {
        /** @var list<object> */
        return DB::connection('access')->select($sql, $bindings);
    }

    /**
     * Write structured sync progress to the dedicated access_sync channel (+ default stack).
     *
     * @param  array<string, mixed>  $context
     */
    private function logSync(string $level, string $message, array $context = []): void
    {
        $channel = (string) config('hrms_access_sync.log_channel', 'access_sync');
        $payload = array_merge(['component' => 'access_sync'], $context);
        $line = '[AccessSync] '.$message;

        try {
            $logger = Log::channel($channel);
        } catch (Throwable) {
            $logger = Log::channel((string) config('logging.default', 'stack'));
        }

        match ($level) {
            'debug' => $logger->debug($line, $payload),
            'warning' => $logger->warning($line, $payload),
            'error' => $logger->error($line, $payload),
            default => $logger->info($line, $payload),
        };
    }

    /**
     * Queue JSON may cast numeric badge strings (e.g. "11614") to int — always normalize to string.
     */
    private function normalizeBadge(mixed $badge): string
    {
        if ($badge === null) {
            return '';
        }

        return trim((string) $badge);
    }

    /**
     * @param  list<mixed>  $badges
     * @return list<string>
     */
    private function normalizeBadgeList(array $badges): array
    {
        $out = [];
        foreach ($badges as $badge) {
            $n = $this->normalizeBadge($badge);
            if ($n !== '') {
                $out[] = $n;
            }
        }

        return array_values(array_unique($out));
    }

    private function normalizeTime(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^\d{2}:\d{2}$/', $raw)) {
            return $raw.':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $raw)) {
            return $raw;
        }
        try {
            return Carbon::parse($raw)->format('H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    private function timesEqual(mixed $a, ?string $b): bool
    {
        return $this->normalizeTime($a) === $this->normalizeTime($b);
    }
}
