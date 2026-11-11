<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports\Concerns;

/**
 * UI shell for Access biometric sync (attendance + leave).
 * Latest sync / in-progress state is mocked until the Access sync implementation is wired.
 */
trait InteractsWithAccessBiometricSyncModal
{
    public bool $showAccessSyncModal = false;

    public bool $accessSyncContentReady = false;

    public bool $showAccessSyncConfirm = false;

    public bool $isAccessSyncing = false;

    /** ISO timestamp when the current (mock) sync started; used to auto-finish the preview. */
    public ?string $accessSyncStartedAt = null;

    /**
     * Latest sync summary for the modal (null = never synced).
     *
     * @var array{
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
    public ?array $accessSyncLatest = null;

    public function openAccessSyncModal(): void
    {
        $this->showAccessSyncModal = true;
        $this->showAccessSyncConfirm = false;
        $this->accessSyncContentReady = false;

        if ($this->isAccessSyncing) {
            // Re-open while a sync is running: keep running state, show in-progress UI.
            if ($this->accessSyncLatest === null) {
                $this->loadLatestAccessSyncForUi();
            }
            $this->accessSyncContentReady = true;

            return;
        }

        $this->accessSyncLatest = null;
        $this->loadLatestAccessSyncForUi();
        $this->accessSyncContentReady = true;
    }

    public function closeAccessSyncModal(): void
    {
        $this->showAccessSyncModal = false;
        $this->accessSyncContentReady = false;
        $this->showAccessSyncConfirm = false;
        // Keep isAccessSyncing / accessSyncStartedAt so reopen still shows "in progress".
    }

    public function beginAccessSyncConfirm(): void
    {
        if (! $this->showAccessSyncModal || ! $this->accessSyncContentReady || $this->isAccessSyncing) {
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
     * UI preview: marks sync as running and keeps the modal open.
     * Real Access → MySQL sync will replace the mock finish later.
     */
    public function confirmAccessSync(): void
    {
        if (! $this->showAccessSyncModal || ! $this->showAccessSyncConfirm || $this->isAccessSyncing) {
            return;
        }

        $this->showAccessSyncConfirm = false;
        $this->isAccessSyncing = true;
        $this->accessSyncStartedAt = now()->toIso8601String();
        $this->accessSyncContentReady = true;
    }

    /**
     * Called by wire:poll while a sync is marked running (UI preview auto-completes after a few seconds).
     */
    public function pollAccessSyncStatus(): void
    {
        if (! $this->isAccessSyncing || blank($this->accessSyncStartedAt)) {
            return;
        }

        try {
            $started = \Illuminate\Support\Carbon::parse($this->accessSyncStartedAt);
        } catch (\Throwable) {
            $this->finishMockAccessSync();

            return;
        }

        // Keep "in progress" visible long enough to reopen the modal and review it.
        if ($started->diffInSeconds(now()) < 8) {
            return;
        }

        $this->finishMockAccessSync();
    }

    protected function finishMockAccessSync(): void
    {
        if (! $this->isAccessSyncing) {
            return;
        }

        $this->isAccessSyncing = false;
        $this->accessSyncStartedAt = null;
        $this->showAccessSyncConfirm = false;

        $this->accessSyncLatest = [
            'syncedAtLabel' => now()->format('d M Y, h:i A'),
            'status' => 'success',
            'statusLabel' => __('Success'),
            'employeeCount' => 42,
            'insertedCount' => 15,
            'updatedCount' => 4,
            'skippedCount' => 23,
            'errorMessage' => null,
        ];

        $this->accessSyncContentReady = true;

        if (property_exists($this, 'alertType') && property_exists($this, 'alertMessage')) {
            $this->alertType = 'success';
            $this->alertMessage = __('Demo sync finished. Real Access seeding will replace this preview.');
        }
    }

    protected function loadLatestAccessSyncForUi(): void
    {
        // Mock latest row for UI only. Replace with latest hrms_access_sync_histories query later.
        $this->accessSyncLatest = [
            'syncedAtLabel' => '11 Nov 2026, 02:40 PM',
            'status' => 'success',
            'statusLabel' => __('Success'),
            'employeeCount' => 42,
            'insertedCount' => 12,
            'updatedCount' => 3,
            'skippedCount' => 27,
            'errorMessage' => null,
        ];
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
