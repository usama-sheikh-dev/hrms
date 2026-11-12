<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports\Concerns;

use App\Jobs\SyncAccessAttendanceJob;
use App\Models\HrmsAccessSyncHistory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Access biometric sync modal: latest history + dispatch queued Job.
 *
 * Keeps a monotonic UI stage (starting → collecting → saving) so Step 2 / the
 * progress bar stay visible even when Phase-2 seed finishes in under one poll.
 */
trait InteractsWithAccessBiometricSyncModal
{
    public const ACCESS_SYNC_STAGE_IDLE = 'idle';

    public const ACCESS_SYNC_STAGE_STARTING = 'starting';

    public const ACCESS_SYNC_STAGE_COLLECTING = 'collecting';

    public const ACCESS_SYNC_STAGE_SAVING = 'saving';

    public const ACCESS_SYNC_STAGE_DONE = 'done';

    /** Seconds to keep the "Saving" stage visible after backend already finished. */
    public const ACCESS_SYNC_SAVING_HOLD_SECONDS = 3;

    /** Seconds to show the completed "Done" stage (full green track) before the result. */
    public const ACCESS_SYNC_DONE_HOLD_SECONDS = 2;

    public bool $showAccessSyncModal = false;

    public bool $accessSyncContentReady = false;

    public bool $showAccessSyncConfirm = false;

    public bool $isAccessSyncing = false;

    public ?int $accessSyncRunningHistoryId = null;

    /**
     * Display stage for Step 1 / Step 2 (may lag briefly behind the DB on purpose).
     */
    public string $accessSyncUiStage = self::ACCESS_SYNC_STAGE_IDLE;

    /**
     * Unix timestamp until which we keep showing "Saving" after completion.
     */
    public ?int $accessSyncHoldUntilTs = null;

    /**
     * Completed summary held while the Saving stage is still on screen.
     *
     * @var array<string, mixed>|null
     */
    public ?array $accessSyncPendingLatest = null;

    /**
     * In-progress parent history summary (chunk progress), when a sync is running.
     *
     * @var array<string, mixed>|null
     */
    public ?array $accessSyncRunning = null;

    /**
     * Latest sync summary for the modal (null = never synced / none completed yet while idle).
     *
     * @var array<string, mixed>|null
     */
    public ?array $accessSyncLatest = null;

    public function openAccessSyncModal(): void
    {
        $this->showAccessSyncModal = true;
        $this->showAccessSyncConfirm = false;
        $this->accessSyncContentReady = false;

        $this->refreshAccessSyncUiState();
        $this->accessSyncContentReady = true;
    }

    public function closeAccessSyncModal(): void
    {
        $this->showAccessSyncModal = false;
        $this->accessSyncContentReady = false;
        $this->showAccessSyncConfirm = false;
        // Keep isAccessSyncing / running history id so reopen still shows in-progress.
    }

    public function beginAccessSyncConfirm(): void
    {
        if (! $this->showAccessSyncModal || ! $this->accessSyncContentReady || $this->isAccessSyncing) {
            return;
        }

        if ($this->findRunningAccessSyncHistory() !== null) {
            $this->refreshAccessSyncUiState();

            return;
        }

        $this->showAccessSyncConfirm = true;
    }

    public function cancelAccessSyncConfirm(): void
    {
        if ($this->isAccessSyncing) {
            return;
        }

        $this->showAccessSyncConfirm = false;
    }

    /**
     * Create history (running) and dispatch SyncAccessAttendanceJob to the queue.
     */
    public function confirmAccessSync(): void
    {
        if (! $this->showAccessSyncModal || ! $this->showAccessSyncConfirm || $this->isAccessSyncing) {
            return;
        }

        if (! Schema::hasTable('hrms_access_sync_histories')) {
            if (property_exists($this, 'alertType') && property_exists($this, 'alertMessage')) {
                $this->alertType = 'error';
                $this->alertMessage = __('Sync history table is missing. Please run migrations first.');
            }
            $this->showAccessSyncConfirm = false;

            return;
        }

        if ($this->findRunningAccessSyncHistory() !== null) {
            $this->showAccessSyncConfirm = false;
            $this->refreshAccessSyncUiState();

            return;
        }

        $loginId = auth()->user()?->loginId ?? auth()->id();

        $isFull = ! HrmsAccessSyncHistory::query()
            ->whereIn('status', [
                HrmsAccessSyncHistory::STATUS_SUCCESS,
                HrmsAccessSyncHistory::STATUS_PARTIAL,
            ])
            ->exists();

        $history = HrmsAccessSyncHistory::query()->create([
            'syncType' => $isFull ? 'full' : 'incremental',
            'status' => HrmsAccessSyncHistory::STATUS_RUNNING,
            'phase' => HrmsAccessSyncHistory::PHASE_FETCHING,
            'badgeFilterCount' => 0,
            'employeeCount' => 0,
            'insertedCount' => 0,
            'updatedCount' => 0,
            'skippedCount' => 0,
            'chunkTotal' => 0,
            'chunkCompleted' => 0,
            'fetchChunkTotal' => 0,
            'fetchChunkCompleted' => 0,
            'seedChunkTotal' => 0,
            'seedChunkCompleted' => 0,
            'triggeredBy' => is_numeric($loginId) ? (int) $loginId : null,
        ]);

        // Orchestrator → Phase 1 fetch batch (Access) → Phase 2 seed batch (MySQL only).
        SyncAccessAttendanceJob::dispatch((int) $history->id);

        try {
            Log::channel((string) config('hrms_access_sync.log_channel', 'access_sync'))
                ->info('[AccessSync] UI dispatched orchestrator Job.', [
                    'component' => 'access_sync',
                    'historyId' => (int) $history->id,
                    'syncType' => $history->syncType,
                    'triggeredBy' => $history->triggeredBy,
                ]);
        } catch (Throwable) {
            Log::info('[AccessSync] UI dispatched orchestrator Job.', [
                'historyId' => (int) $history->id,
                'syncType' => $history->syncType,
            ]);
        }

        $this->showAccessSyncConfirm = false;
        $this->isAccessSyncing = true;
        $this->accessSyncRunningHistoryId = (int) $history->id;
        $this->accessSyncRunning = $history->fresh()?->toUiSummary();
        $this->accessSyncUiStage = self::ACCESS_SYNC_STAGE_STARTING;
        $this->accessSyncHoldUntilTs = null;
        $this->accessSyncPendingLatest = null;
        $this->accessSyncContentReady = true;
        $this->loadLatestCompletedAccessSyncForUi();
    }

    /**
     * Poll while a sync Job is running (or while the Saving stage is briefly held).
     */
    public function pollAccessSyncStatus(): void
    {
        if (
            ! $this->isAccessSyncing
            && $this->accessSyncRunningHistoryId === null
            && $this->accessSyncHoldUntilTs === null
            && $this->findRunningAccessSyncHistory() === null
        ) {
            return;
        }

        $wasRunning = $this->isAccessSyncing;
        $this->refreshAccessSyncUiState();

        if ($wasRunning && ! $this->isAccessSyncing && property_exists($this, 'alertType') && property_exists($this, 'alertMessage')) {
            $status = (string) ($this->accessSyncLatest['status'] ?? '');
            if ($status === HrmsAccessSyncHistory::STATUS_FAILED) {
                $this->alertType = 'error';
                $this->alertMessage = $this->accessSyncLatest['errorMessage']
                    ?? __('Biometric sync failed.');
            } elseif ($status === HrmsAccessSyncHistory::STATUS_PARTIAL) {
                $this->alertType = 'warning';
                $this->alertMessage = __('Biometric sync finished with warnings. Check the last sync result.');
            } else {
                $this->alertType = 'success';
                $this->alertMessage = __('Biometric sync finished successfully.');
            }
        }
    }

    protected function refreshAccessSyncUiState(): void
    {
        // Held presentation after backend finished: Saving (green through Saving) → Done (full green) → result.
        if ($this->accessSyncPendingLatest !== null) {
            if ($this->accessSyncHoldUntilTs !== null && time() < $this->accessSyncHoldUntilTs) {
                $this->isAccessSyncing = true;
                if ($this->accessSyncUiStage === self::ACCESS_SYNC_STAGE_DONE) {
                    $this->accessSyncRunning = $this->doneStageSummary($this->accessSyncPendingLatest);
                } else {
                    $this->accessSyncUiStage = self::ACCESS_SYNC_STAGE_SAVING;
                    $this->accessSyncRunning = $this->savingStageSummary($this->accessSyncPendingLatest);
                }

                return;
            }

            // Saving hold finished — briefly show Done with full green track before closing.
            if ($this->accessSyncUiStage !== self::ACCESS_SYNC_STAGE_DONE) {
                $this->accessSyncUiStage = self::ACCESS_SYNC_STAGE_DONE;
                $this->accessSyncHoldUntilTs = time() + self::ACCESS_SYNC_DONE_HOLD_SECONDS;
                $this->isAccessSyncing = true;
                $this->accessSyncRunning = $this->doneStageSummary($this->accessSyncPendingLatest);

                return;
            }

            $this->completeAccessSyncUi($this->accessSyncPendingLatest);

            return;
        }

        // Prefer the history we started so completion is detected even if status flipped mid-poll.
        if ($this->accessSyncRunningHistoryId !== null) {
            $tracked = HrmsAccessSyncHistory::query()->find($this->accessSyncRunningHistoryId);
            if ($tracked && $tracked->isRunning()) {
                $tracked->refresh();
                $this->applyRunningAccessSyncUi($tracked);

                return;
            }

            if ($tracked && ! $tracked->isRunning()) {
                $this->beginSavingHoldThenComplete($tracked->toUiSummary());

                return;
            }

            // Tracked row gone — fall through to any other running sync / idle.
            $this->accessSyncRunningHistoryId = null;
        }

        $running = $this->findRunningAccessSyncHistory();
        if ($running) {
            $running->refresh();
            $this->accessSyncRunningHistoryId = (int) $running->id;
            $this->applyRunningAccessSyncUi($running);

            return;
        }

        $this->isAccessSyncing = false;
        $this->accessSyncRunningHistoryId = null;
        $this->accessSyncRunning = null;
        $this->accessSyncUiStage = self::ACCESS_SYNC_STAGE_IDLE;
        $this->accessSyncHoldUntilTs = null;
        $this->accessSyncPendingLatest = null;
        $this->loadLatestCompletedAccessSyncForUi();
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    protected function beginSavingHoldThenComplete(array $summary): void
    {
        // Always show Saving as a distinct step, even when Phase 2 finished in <1s.
        $this->accessSyncPendingLatest = $summary;
        $this->accessSyncUiStage = self::ACCESS_SYNC_STAGE_SAVING;
        $this->accessSyncHoldUntilTs = time() + self::ACCESS_SYNC_SAVING_HOLD_SECONDS;
        $this->isAccessSyncing = true;
        $this->accessSyncRunning = $this->savingStageSummary($summary);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    protected function completeAccessSyncUi(array $summary): void
    {
        $this->isAccessSyncing = false;
        $this->accessSyncRunningHistoryId = null;
        $this->accessSyncRunning = null;
        $this->accessSyncLatest = $summary;
        $this->accessSyncUiStage = self::ACCESS_SYNC_STAGE_IDLE;
        $this->accessSyncHoldUntilTs = null;
        $this->accessSyncPendingLatest = null;
    }

    protected function applyRunningAccessSyncUi(HrmsAccessSyncHistory $history): void
    {
        $this->isAccessSyncing = true;
        $summary = $history->toUiSummary();
        $this->accessSyncRunning = $summary;
        $this->accessSyncUiStage = $this->advanceAccessSyncUiStage(
            $this->accessSyncUiStage,
            $this->resolveBackendAccessSyncStage($history)
        );
        $this->loadLatestCompletedAccessSyncForUi();
    }

    protected function resolveBackendAccessSyncStage(HrmsAccessSyncHistory $history): string
    {
        if (! $history->isRunning()) {
            return self::ACCESS_SYNC_STAGE_SAVING;
        }

        if ($history->phase === HrmsAccessSyncHistory::PHASE_SEEDING) {
            return self::ACCESS_SYNC_STAGE_SAVING;
        }

        if ((int) ($history->fetchChunkTotal ?? 0) > 0) {
            return self::ACCESS_SYNC_STAGE_COLLECTING;
        }

        return self::ACCESS_SYNC_STAGE_STARTING;
    }

    protected function advanceAccessSyncUiStage(string $current, string $backend): string
    {
        $order = [
            self::ACCESS_SYNC_STAGE_IDLE => 0,
            self::ACCESS_SYNC_STAGE_STARTING => 1,
            self::ACCESS_SYNC_STAGE_COLLECTING => 2,
            self::ACCESS_SYNC_STAGE_SAVING => 3,
        ];

        $currentRank = $order[$current] ?? 0;
        $backendRank = $order[$backend] ?? 0;

        if ($backendRank > $currentRank) {
            return $backend;
        }

        if ($current === self::ACCESS_SYNC_STAGE_IDLE) {
            return $backend;
        }

        return $current;
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    protected function savingStageSummary(array $summary): array
    {
        $total = (int) ($summary['seedChunkTotal'] ?? $summary['chunkTotal'] ?? 0);
        $done = (int) ($summary['seedChunkCompleted'] ?? $summary['chunkCompleted'] ?? 0);
        $percent = $total > 0
            ? (int) min(100, max(0, (int) round(($done / $total) * 100)))
            : 0;

        return array_merge($summary, [
            'phase' => HrmsAccessSyncHistory::PHASE_SEEDING,
            'phaseLabel' => __('Updating HRMS records'),
            'chunkTotal' => $total,
            'chunkCompleted' => $done,
            'progressPercent' => $percent,
        ]);
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    protected function doneStageSummary(array $summary): array
    {
        return array_merge($summary, [
            'phase' => HrmsAccessSyncHistory::PHASE_DONE,
            'phaseLabel' => __('Sync complete'),
        ]);
    }

    protected function findRunningAccessSyncHistory(): ?HrmsAccessSyncHistory
    {
        if (! Schema::hasTable('hrms_access_sync_histories')) {
            return null;
        }

        return HrmsAccessSyncHistory::query()
            ->where('status', HrmsAccessSyncHistory::STATUS_RUNNING)
            ->orderByDesc('id')
            ->first();
    }

    protected function loadLatestCompletedAccessSyncForUi(): void
    {
        if (! Schema::hasTable('hrms_access_sync_histories')) {
            $this->accessSyncLatest = null;

            return;
        }

        $latest = HrmsAccessSyncHistory::query()
            ->whereIn('status', [
                HrmsAccessSyncHistory::STATUS_SUCCESS,
                HrmsAccessSyncHistory::STATUS_PARTIAL,
                HrmsAccessSyncHistory::STATUS_FAILED,
            ])
            ->orderByDesc('id')
            ->first();

        $this->accessSyncLatest = $latest?->toUiSummary();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getAccessSyncLatest(): ?array
    {
        return $this->accessSyncLatest;
    }
}
