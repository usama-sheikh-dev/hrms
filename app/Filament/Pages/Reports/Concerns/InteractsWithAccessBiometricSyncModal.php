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
 */
trait InteractsWithAccessBiometricSyncModal
{
    public bool $showAccessSyncModal = false;

    public bool $accessSyncContentReady = false;

    public bool $showAccessSyncConfirm = false;

    public bool $isAccessSyncing = false;

    public ?int $accessSyncRunningHistoryId = null;

    /**
     * In-progress parent history summary (chunk progress), when a sync is running.
     *
     * @var array{
     *     syncedAtLabel: string,
     *     status: string,
     *     statusLabel: string,
     *     syncType: string,
     *     employeeCount: int,
     *     insertedCount: int,
     *     updatedCount: int,
     *     skippedCount: int,
     *     chunkTotal: int,
     *     chunkCompleted: int,
     *     errorMessage: string|null
     * }|null
     */
    public ?array $accessSyncRunning = null;

    /**
     * Latest sync summary for the modal (null = never synced / none completed yet while idle).
     *
     * @var array{
     *     syncedAtLabel: string,
     *     status: string,
     *     statusLabel: string,
     *     syncType: string,
     *     employeeCount: int,
     *     insertedCount: int,
     *     updatedCount: int,
     *     skippedCount: int,
     *     chunkTotal: int,
     *     chunkCompleted: int,
     *     errorMessage: string|null
     * }|null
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
        $this->accessSyncContentReady = true;
        $this->loadLatestCompletedAccessSyncForUi();
    }

    /**
     * Poll while a sync Job is running (queue worker updates the history row).
     */
    public function pollAccessSyncStatus(): void
    {
        if (
            ! $this->isAccessSyncing
            && $this->accessSyncRunningHistoryId === null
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
        // Prefer the history we started so completion is detected even if status flipped mid-poll.
        if ($this->accessSyncRunningHistoryId !== null) {
            $tracked = HrmsAccessSyncHistory::query()->find($this->accessSyncRunningHistoryId);
            if ($tracked && $tracked->isRunning()) {
                // Avoid stale Eloquent attributes while the queue worker updates the same row.
                $tracked->refresh();
                $this->isAccessSyncing = true;
                $this->accessSyncRunning = $tracked->toUiSummary();
                $this->loadLatestCompletedAccessSyncForUi();

                return;
            }

            if ($tracked && ! $tracked->isRunning()) {
                $this->isAccessSyncing = false;
                $this->accessSyncRunningHistoryId = null;
                $this->accessSyncRunning = null;
                $this->accessSyncLatest = $tracked->toUiSummary();

                return;
            }

            // Tracked row gone — fall through to any other running sync / idle.
            $this->accessSyncRunningHistoryId = null;
        }

        $running = $this->findRunningAccessSyncHistory();
        if ($running) {
            $running->refresh();
            $this->isAccessSyncing = true;
            $this->accessSyncRunningHistoryId = (int) $running->id;
            $this->accessSyncRunning = $running->toUiSummary();
            $this->loadLatestCompletedAccessSyncForUi();

            return;
        }

        $this->isAccessSyncing = false;
        $this->accessSyncRunningHistoryId = null;
        $this->accessSyncRunning = null;
        $this->loadLatestCompletedAccessSyncForUi();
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
     * @return array{
     *     syncedAtLabel: string,
     *     status: string,
     *     statusLabel: string,
     *     employeeCount: int,
     *     insertedCount: int,
     *     updatedCount: int,
     *     skippedCount: int,
     *     errorMessage: string|null
     * }|null
     */
    public function getAccessSyncLatest(): ?array
    {
        return $this->accessSyncLatest;
    }
}
