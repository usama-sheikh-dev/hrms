<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsEmployeeProfilePdfService;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeProfileExportStatus;
use App\Support\HrmsEmployeeProfilePdfSections;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

trait ManagesHrmsEmployeeProfileDownload
{
    public bool $showProfileDownloadModal = false;

    public ?int $profileDownloadEmployeeId = null;

    public string $profileDownloadEmployeeLabel = '';

    /** @var list<string> */
    public array $profileDownloadSections = [];

    public bool $isExporting = false;

    public function openProfileDownloadModal(int $employeeId): void
    {
        if (! Hrms::canDownloadGeneratedExports(Auth::user())) {
            $this->dispatch('hrms-download-profile-open-failed');
            $this->flashProfileExportAlert('error', __('Downloading profile PDFs is not allowed for your role.'));

            return;
        }

        $employee = $this->findEmployeeForProfileDownload($employeeId);
        if ($employee === null) {
            $this->dispatch('hrms-download-profile-open-failed');
            $this->flashProfileExportAlert('error', __('Employee not found or not accessible.'));

            return;
        }

        $this->profileDownloadEmployeeId = (int) $employee->id;
        $this->profileDownloadEmployeeLabel = trim($employee->full_name);
        $this->profileDownloadSections = HrmsEmployeeProfilePdfSections::defaultKeys();
        $this->showProfileDownloadModal = true;
    }

    public function closeProfileDownloadModal(): void
    {
        $this->showProfileDownloadModal = false;
        $this->profileDownloadEmployeeId = null;
        $this->profileDownloadEmployeeLabel = '';
        $this->profileDownloadSections = [];
    }

    public function downloadEmployeeProfile(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        $employeeId = (int) ($this->profileDownloadEmployeeId ?? 0);
        $employee = $this->findEmployeeForProfileDownload($employeeId);
        if ($employee === null) {
            $this->flashProfileExportAlert('error', __('Employee not found or not accessible.'));

            return;
        }

        // View-only Directors may download generated profile PDFs (not uploaded employee docs).
        if (! Hrms::canDownloadGeneratedExports(Auth::user())) {
            $this->flashProfileExportAlert('error', __('Downloading profile PDFs is not allowed for your role.'));

            return;
        }

        $sections = HrmsEmployeeProfilePdfSections::sanitize($this->profileDownloadSections);
        if ($sections === []) {
            $this->flashProfileExportAlert('warning', __('Select at least one section to include in the profile PDF.'));

            return;
        }

        $this->isExporting = true;

        @ini_set('memory_limit', '512M');
        @set_time_limit(600);

        $exporter = app(HrmsEmployeeProfilePdfService::class);
        $filename = $exporter->filename($employee);
        $storedPath = 'hrms-employee-profile-exports/'.$userId.'-'.$employeeId.'-sync-'.uniqid('', true).'.pdf';
        $absolutePath = Storage::disk('local')->path($storedPath);

        try {
            $exporter->write($absolutePath, $employee, $sections);
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);
            $this->isExporting = false;
            $this->flashProfileExportAlert('error', __('Employee profile PDF failed. Please try again.'));

            return;
        }

        if (! is_file($absolutePath)) {
            $this->isExporting = false;
            $this->flashProfileExportAlert('error', __('The profile PDF could not be found. Please generate it again.'));

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsEmployeeProfileExportStatus::putDownload($userId, $token, $storedPath, $filename);
        $this->closeProfileDownloadModal();
        $this->isExporting = false;
        $this->flashProfileExportAlert('success', __('Employee profile PDF is ready. Your download should start automatically.'));

        $url = route('hrms.employee-profile.export.download', ['token' => $token]);
        $this->js('(() => { const link = document.createElement("a"); link.href = '.json_encode($url).'; link.rel = "noopener"; document.body.appendChild(link); link.click(); link.remove(); })()');
    }

    /**
     * @return list<array{key: string, label: string, default: bool, locked?: bool}>
     */
    public function profileDownloadSectionOptions(): array
    {
        return HrmsEmployeeProfilePdfSections::catalog();
    }

    /**
     * Select all optional sections, or clear them when every optional section is already selected.
     * Locked Personal / Employment sections always remain included.
     */
    public function toggleAllProfileDownloadSections(): void
    {
        $optional = HrmsEmployeeProfilePdfSections::optionalKeys();
        if ($optional === []) {
            $this->profileDownloadSections = HrmsEmployeeProfilePdfSections::requiredKeys();

            return;
        }

        if ($this->profileDownloadOptionalSectionsFullySelected()) {
            $this->profileDownloadSections = HrmsEmployeeProfilePdfSections::requiredKeys();

            return;
        }

        $this->profileDownloadSections = HrmsEmployeeProfilePdfSections::allowedKeys();
    }

    public function profileDownloadOptionalSectionsFullySelected(): bool
    {
        $optional = HrmsEmployeeProfilePdfSections::optionalKeys();
        if ($optional === []) {
            return false;
        }

        return collect($optional)
            ->every(fn (string $key): bool => in_array($key, $this->profileDownloadSections, true));
    }

    public function profileDownloadOptionalSectionsPartiallySelected(): bool
    {
        $optional = HrmsEmployeeProfilePdfSections::optionalKeys();
        if ($optional === []) {
            return false;
        }

        $selectedCount = collect($optional)
            ->filter(fn (string $key): bool => in_array($key, $this->profileDownloadSections, true))
            ->count();

        return $selectedCount > 0 && $selectedCount < count($optional);
    }

    public function profileDownloadOptionalSelectedCount(): int
    {
        return collect(HrmsEmployeeProfilePdfSections::optionalKeys())
            ->filter(fn (string $key): bool => in_array($key, $this->profileDownloadSections, true))
            ->count();
    }

    protected function flashProfileExportAlert(string $type, string $message): void
    {
        $this->alertType = $type === 'error' ? 'error' : ($type === 'warning' ? 'warning' : ($type === 'info' ? 'info' : 'success'));
        $this->alertMessage = $message;
    }

    protected function findEmployeeForProfileDownload(int $employeeId): ?HrmsEmployee
    {
        if ($employeeId <= 0) {
            return null;
        }

        $employee = HrmsEmployee::query()
            ->tap(fn (Builder $query): Builder => HrmsAdPortalAccess::constrainEmployeesQuery($query))
            ->find($employeeId);

        if ($employee === null || ! HrmsEmployeeResource::canView($employee)) {
            return null;
        }

        return $employee;
    }
}
