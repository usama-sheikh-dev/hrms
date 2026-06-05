@if($this->detailEmployeeId)
    @php
        $period = $this->resolvedMonthlyReportPeriod();
    @endphp

    <x-hrms.attendance-detail-modal
        :employee="$this->getDetailEmployee()"
        :records="$this->getEmployeeDetailRecords()"
        :period-subtitle="$this->monthlyReportMonthLabel().' ('.$period['effectiveFrom'].' — '.$period['effectiveTo'].')'"
    />
@endif
