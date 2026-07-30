@include('filament.pages.hrms-reports.partials.attendance-sheet-table', [
    'records' => $this->getMonthlyRecords(),
    'showDate' => true,
])
