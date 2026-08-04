@php
    use App\Models\HrmsEmployee;
    use App\Support\HrmsAdPortalAccess;
    use App\Support\HrmsLeaveAccess;
    use App\Support\HrmsLeaveNature;

    $showOnBehalfEmployeePicker = HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user());
    $isEdit = isset($this->record) && $this->record && $this->record->exists;

    $employeeQuery = HrmsEmployee::query()
        ->where('isActive', true)
        ->where('status', 'active');
    HrmsAdPortalAccess::constrainEmployeesQuery($employeeQuery);

    $employeeOptions = $employeeQuery
        ->orderBy('fullName')
        ->get(['id', 'fullName', 'employeeCode'])
        ->map(fn ($e) => [
            'id' => $e->id,
            'name' => ($e->employeeCode ? $e->employeeCode.' — ' : '').$e->full_name,
        ])
        ->values()
        ->all();

    $leaveTypeOptions = HrmsLeaveNature::primaryLeaveTypeDropdownOptions();
    $lfpTypeId = HrmsLeaveNature::typeIdForCode(HrmsLeaveNature::CODE_LFP);
    $exPakistanTypeId = HrmsLeaveNature::typeIdForCode(HrmsLeaveNature::CODE_EX_PAKISTAN);
    $lfpSubTypeDropdownOptions = HrmsLeaveNature::lfpSubTypeDropdownOptions();

    $selectedLeaveTypeId = (int) ($this->data['leaveTypeId'] ?? 0);
    $selectedLfpSubType = (string) ($this->data['lfpSubType'] ?? '');
    $isLfpSelected = HrmsLeaveNature::isLfpSelection($selectedLeaveTypeId, $lfpTypeId);
    $isExPakistanSelected = $exPakistanTypeId && $selectedLeaveTypeId === (int) $exPakistanTypeId;
    $calculatedDays = $this->calculatedLeaveDays;
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    @if($showOnBehalfEmployeePicker)
        <x-reusable-dropdown
            wireModel="data.employeeId"
            label="Employee"
            :required="true"
            errorKey="data.employeeId"
            placeholder="Select employee"
            :options="$employeeOptions"
            :disabled="$isEdit"
            colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
        />
    @else
        <div class="col-span-12 rounded-md border border-defaultborder dark:border-defaultborder/20 bg-light dark:bg-bodybg px-4 py-3 text-sm text-defaulttextcolor">
            This request is for <strong>your</strong> employee profile and will be submitted for approval.
        </div>
    @endif

    <x-reusable-dropdown
        wireModel="data.leaveTypeId"
        label="Leave type"
        :required="true"
        errorKey="data.leaveTypeId"
        placeholder="Select leave type"
        :options="$leaveTypeOptions"
        :reactive="true"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    @if($isLfpSelected)
        <div class="col-span-12 xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12" wire:key="lfp-subtype-dropdown">
            <x-reusable-dropdown
                wireModel="data.lfpSubType"
                label="Leave on Full Pay (LFP) type"
                :required="true"
                errorKey="data.lfpSubType"
                placeholder="Select LFP type"
                :options="$lfpSubTypeDropdownOptions"
                valueField="id"
                displayField="name"
                :reactive="true"
                colSpan=""
            />
        </div>

        @if($selectedLfpSubType === HrmsLeaveNature::LFP_OTHER)
            <x-reusable-text-field
                wireModel="data.lfpOtherDetail"
                label="Other (specify)"
                :required="true"
                errorKey="data.lfpOtherDetail"
                placeholder="Specify other leave on full pay type"
                colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            />
        @endif
    @endif

    @if($isExPakistanSelected)
        <x-reusable-text-field
            wireModel="data.exPakistanPurpose"
            label="Purpose"
            :required="true"
            errorKey="data.exPakistanPurpose"
            placeholder="Purpose of Ex-Pakistan leave"
            colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
        />
    @endif

    <x-reusable-date-picker
        wireModel="data.startDate"
        label="From Date"
        :required="true"
        errorKey="data.startDate"
        placeholder="dd-mm-yyyy"
        maxDate=""
        minDate=""
        :reactive="true"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-date-picker
        wireModel="data.endDate"
        label="To Date"
        :required="true"
        errorKey="data.endDate"
        placeholder="dd-mm-yyyy"
        maxDate=""
        minDate=""
        :reactive="true"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <div class="col-span-12 xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12">
        <label class="ti-form-label">Period of leave (days)</label>
        <input
            type="text"
            class="form-control bg-light cursor-default"
            style="padding: 0.6rem 0.75rem !important;"
            value="{{ $calculatedDays !== null ? (string) $calculatedDays : '—' }}"
            readonly
            tabindex="-1"
            aria-live="polite"
        />
        <p class="text-xs text-textmuted mt-1 mb-0">Calculated automatically from the From and To dates (inclusive).</p>
    </div>

    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        @include('filament.resources.hrms.leave-requests.partials.leave-request-attachment-upload')
    </div>

    <x-hrms.form-textarea-field
        wireModel="data.reason"
        label="Reason / details"
        :required="true"
        errorKey="data.reason"
        placeholder="Additional details, hospital name, contact while away, etc."
        :rows="4"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
