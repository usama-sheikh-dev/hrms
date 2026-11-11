<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports\Concerns;

/**
 * UI shell for Access biometric sync (attendance + leave).
 * Latest sync is mocked until the Access sync implementation is wired.
 */
trait InteractsWithAccessBiometricSyncModal
{
    public bool $showAccessSyncModal = false;

    public bool $accessSyncContentReady = false;

    public bool $showAccessSyncConfirm = false;

    public bool $isAccessSyncing = false;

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
        $this->isAccessSyncing = false;
        $this->accessSyncContentReady = false;
        $this->accessSyncLatest = null;

        $this->loadLatestAccessSyncForUi();

        $this->accessSyncContentReady = true;
    }

    public function closeAccessSyncModal(): void
    {
        $this->showAccessSyncModal = false;
        $this->accessSyncContentReady = false;
        $this->showAccessSyncConfirm = false;
        $this->isAccessSyncing = false;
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
        $this->showAccessSyncConfirm = false;
        $this->isAccessSyncing = false;
    }

    /**
     * UI stub only — real Access → MySQL sync will replace this later.
     */
    public function confirmAccessSync(): void
    {
        if (! $this->showAccessSyncModal || ! $this->showAccessSyncConfirm) {
            return;
        }

        $this->isAccessSyncing = true;

        // Placeholder until the Access sync command is wired.
        $this->isAccessSyncing = false;
        $this->showAccessSyncConfirm = false;
        $this->accessSyncContentReady = false;
        $this->showAccessSyncModal = false;

        if (property_exists($this, 'alertType') && property_exists($this, 'alertMessage')) {
            $this->alertType = 'info';
            $this->alertMessage = __('Biometric sync UI is ready. Access database sync will run here after the integration is implemented.');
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
