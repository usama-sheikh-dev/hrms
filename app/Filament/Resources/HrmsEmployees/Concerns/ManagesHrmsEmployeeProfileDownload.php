<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Jobs\ExportHrmsEmployeeProfileJob;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsEmployeeProfilePdfService;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsAttendanceQueue;
use App\Support\HrmsEmployeeProfileExportStatus;
use App\Support\HrmsEmployeeProfilePdfSections;
use Filament\Notifications\Notification;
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

    public bool $profileExportInBackground = false;

    public bool $profileExportReady = false;

    public function mountManagesHrmsEmployeeProfileDownload(): void
    {
        $this->syncProfileExportFlag();
    }

    public function hydrateManagesHrmsEmployeeProfileDownload(): void
    {
        $this->syncProfileExportFlag();
    }

    public function openProfileDownloadModal(int $employeeId): void
    {
        if (! Hrms::canDownloadGeneratedExports(Auth::user())) {
            Notification::make()
                ->title(__('Downloading profile PDFs is not allowed for your role.'))
                ->danger()
                ->send();

            return;
        }

        $employee = $this->findEmployeeForProfileDownload($employeeId);
        if ($employee === null) {
            Notification::make()
                ->title(__('Employee not found or not accessible.'))
                ->danger()
                ->send();

            return;
        }

        $this->profileDownloadEmployeeId = (int) $employee->id;
        $this->profileDownloadEmployeeLabel = trim($employee->full_name.(filled($employee->employeeCode) ? ' ('.$employee->employeeCode.')' : ''));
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

        if (HrmsEmployeeProfileExportStatus::isBusy($userId)) {
            Notification::make()
                ->title(__('A profile PDF is already being prepared. Please wait for it to finish.'))
                ->warning()
                ->send();

            return;
        }

        $employeeId = (int) ($this->profileDownloadEmployeeId ?? 0);
        $employee = $this->findEmployeeForProfileDownload($employeeId);
        if ($employee === null) {
            Notification::make()
                ->title(__('Employee not found or not accessible.'))
                ->danger()
                ->send();

            return;
        }

        // View-only Directors may download generated profile PDFs (not uploaded employee docs).
        if (! Hrms::canDownloadGeneratedExports(Auth::user())) {
            Notification::make()
                ->title(__('Downloading profile PDFs is not allowed for your role.'))
                ->danger()
                ->send();

            return;
        }

        $sections = HrmsEmployeeProfilePdfSections::sanitize($this->profileDownloadSections);
        if ($sections === []) {
            Notification::make()
                ->title(__('Select at least one section to include in the profile PDF.'))
                ->warning()
                ->send();

            return;
        }

        $exporter = app(HrmsEmployeeProfilePdfService::class);
        $filename = $exporter->filename($employee);
        $storedPath = 'hrms-employee-profile-exports/'.$userId.'-'.$employeeId.'-'.uniqid('', true).'.pdf';

        HrmsEmployeeProfileExportStatus::put($userId, [
            'status' => HrmsEmployeeProfileExportStatus::QUEUED,
            'message' => __('Employee profile PDF is queued.'),
            'filename' => $filename,
            'path' => $storedPath,
            'employeeId' => $employeeId,
        ]);

        dispatch(new ExportHrmsEmployeeProfileJob(
            $userId,
            $employeeId,
            $sections,
            $storedPath,
            $filename,
        ));
        HrmsAttendanceQueue::ensureWorker();

        $this->closeProfileDownloadModal();
        $this->profileExportInBackground = true;
        $this->profileExportReady = false;

        Notification::make()
            ->title(__('Profile PDF started in the background. You can keep using this page; download will be ready when it finishes.'))
            ->success()
            ->send();
    }

    public function checkEmployeeProfileExportStatus(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            $this->profileExportInBackground = false;
            $this->profileExportReady = false;

            return;
        }

        $status = HrmsEmployeeProfileExportStatus::get($userId);
        if ($status === null) {
            $this->profileExportInBackground = false;
            $this->profileExportReady = false;

            return;
        }

        if (HrmsEmployeeProfileExportStatus::isBusy($userId)) {
            $this->profileExportInBackground = true;
            $this->profileExportReady = false;
            if (($status['status'] ?? '') === HrmsEmployeeProfileExportStatus::QUEUED) {
                HrmsAttendanceQueue::ensureWorker();
            }

            return;
        }

        $this->profileExportInBackground = false;

        if (($status['status'] ?? '') === HrmsEmployeeProfileExportStatus::DONE) {
            $alreadyReady = $this->profileExportReady;
            $this->profileExportReady = true;
            if (! $alreadyReady) {
                Notification::make()
                    ->title((string) ($status['message'] ?? __('Employee profile PDF is ready.')))
                    ->success()
                    ->send();
            }

            return;
        }

        $this->profileExportReady = false;
        HrmsEmployeeProfileExportStatus::forget($userId);
        Notification::make()
            ->title((string) ($status['message'] ?? __('Employee profile PDF failed. Please try again.')))
            ->danger()
            ->send();
    }

    public function downloadEmployeeProfileExport(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        $status = HrmsEmployeeProfileExportStatus::get($userId);
        if ($status === null || ($status['status'] ?? '') !== HrmsEmployeeProfileExportStatus::DONE) {
            Notification::make()
                ->title(__('The profile PDF is not ready yet. Please wait and try again.'))
                ->warning()
                ->send();

            return;
        }

        $relative = (string) ($status['path'] ?? '');
        $filename = (string) ($status['filename'] ?? 'employee-profile.pdf');
        $absolute = $relative !== '' ? Storage::disk('local')->path($relative) : '';

        if ($absolute === '' || ! is_file($absolute)) {
            HrmsEmployeeProfileExportStatus::forget($userId);
            $this->profileExportReady = false;
            Notification::make()
                ->title(__('The profile PDF could not be found. Please generate it again.'))
                ->danger()
                ->send();

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsEmployeeProfileExportStatus::putDownload($userId, $token, $relative, $filename);
        $this->profileExportReady = false;
        HrmsEmployeeProfileExportStatus::forget($userId);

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

    protected function syncProfileExportFlag(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        $this->profileExportInBackground = HrmsEmployeeProfileExportStatus::isBusy($userId);
        $this->profileExportReady = HrmsEmployeeProfileExportStatus::isReady($userId);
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
