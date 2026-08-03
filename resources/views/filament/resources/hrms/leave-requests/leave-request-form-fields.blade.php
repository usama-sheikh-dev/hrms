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
            colSpan="xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12"
        />
    @else
        <div class="col-span-12 rounded-md border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            This request is for <strong>your</strong> employee profile and will be submitted for approval.
        </div>
    @endif

    {{-- All leave types in one dropdown; LFP sub-types appear in a second dropdown only when LFP is chosen --}}
    <x-reusable-dropdown
        wireModel="data.leaveTypeId"
        label="Leave type"
        :required="true"
        errorKey="data.leaveTypeId"
        placeholder="Select leave type"
        :options="$leaveTypeOptions"
        :reactive="true"
        colSpan="xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12"
    />

    @if($isLfpSelected)
        <div class="col-span-12" wire:key="lfp-subtype-dropdown">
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
                colSpan="xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12"
            />
        </div>

        @if($selectedLfpSubType === HrmsLeaveNature::LFP_OTHER)
            <div class="col-span-12 xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12" wire:key="lfp-other-detail">
                <label class="ti-form-label">Other (specify) <span class="text-danger">*</span></label>
                <input
                    type="text"
                    wire:model.defer="data.lfpOtherDetail"
                    class="form-control @error('data.lfpOtherDetail') border-danger @enderror"
                    placeholder="Specify other leave on full pay type"
                />
                @error('data.lfpOtherDetail')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>
        @endif
    @endif

    @if($isExPakistanSelected)
        <div class="col-span-12 xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12" wire:key="ex-pakistan-purpose">
            <label class="ti-form-label">Purpose <span class="text-danger">*</span></label>
            <input
                type="text"
                wire:model.defer="data.exPakistanPurpose"
                class="form-control @error('data.exPakistanPurpose') border-danger @enderror"
                placeholder="Purpose of Ex-Pakistan leave"
            />
            @error('data.exPakistanPurpose')
                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
            @enderror
        </div>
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
            class="form-control bg-slate-50"
            value="{{ $calculatedDays !== null ? (string) $calculatedDays : '—' }}"
            readonly
            tabindex="-1"
            aria-live="polite"
        />
        <p class="text-xs text-slate-500 mt-1 mb-0">Calculated automatically from the From and To dates (inclusive).</p>
    </div>

    <div class="col-span-12">
        <label class="ti-form-label">Reason / details <span class="text-danger">*</span></label>
        <textarea
            wire:model.defer="data.reason"
            rows="4"
            class="form-control"
            style="padding: 0.6rem 0.75rem !important;"
            placeholder="Additional details, hospital name, contact while away, etc."
            required
        ></textarea>
        @error('data.reason')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>

    <div class="col-span-12">
        @include('filament.resources.hrms.leave-requests.partials.leave-request-attachment-upload')
    </div>
</div>
