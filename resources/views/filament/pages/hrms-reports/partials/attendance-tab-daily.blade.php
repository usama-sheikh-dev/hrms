@include('filament.pages.hrms-reports.partials.attendance-sheet-table', [
    'records' => $this->getDailyRecords(),
    'showDate' => false,
])
