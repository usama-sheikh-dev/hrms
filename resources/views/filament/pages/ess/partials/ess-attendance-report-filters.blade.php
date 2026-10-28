{{-- ESS attendance filters — same shell as admin /admin/attendances (attendance-report-filters). --}}
@include('filament.pages.hrms-reports.partials.attendance-report-filters', [
    'boxTitle' => $boxTitle ?? __('Attendance'),
    'activeTab' => $activeTab ?? $this->attendanceViewTab,
    'filtersUiKey' => $filtersUiKey ?? ($this->filtersUiKey ?? 0),
    'statusOptions' => $statusOptions ?? [],
    'employeeOptions' => $employeeOptions ?? [],
    'designationOptions' => $designationOptions ?? [],
    'wingOptions' => $wingOptions ?? [],
    'showReset' => (bool) ($showReset ?? false),
    'showExport' => false,
    'isExporting' => false,
])
