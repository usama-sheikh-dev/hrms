@php
    use App\Support\HrmsAttendanceFormOptions;
    use App\Support\HrmsAttendanceStatuses;

    $isAttendanceEdit = isset($this->record) && $this->record && $this->record->exists;

    $selectedTypeId = filled($this->data['employeeTypeId'] ?? null)
        ? (int) $this->data['employeeTypeId']
        : null;
    $selectedDesignation = trim((string) ($this->data['employeeTitle'] ?? ''));
    $wingDisplay = trim((string) ($this->data['wing'] ?? ''));

    $statusOptions = HrmsAttendanceStatuses::typeOptions(includeAll: false);
    $employmentTypeOptions = HrmsAttendanceFormOptions::employmentTypeOptions();
    $designationOptions = $selectedTypeId
        ? HrmsAttendanceFormOptions::designationOptions($selectedTypeId)
        : [];
    $employeeOptions = HrmsAttendanceFormOptions::employeeOptions(
        $selectedTypeId,
        $selectedDesignation !== '' ? $selectedDesignation : null,
    );

    // Keep the current designation selectable even if the catalog no longer lists it.
    if ($selectedDesignation !== '') {
        $hasDesignation = collect($designationOptions)->contains(
            fn (array $opt): bool => mb_strtolower(trim((string) $opt['id'])) === mb_strtolower($selectedDesignation)
        );
        if (! $hasDesignation) {
            array_unshift($designationOptions, [
                'id' => $selectedDesignation,
                'name' => $selectedDesignation,
            ]);
        }
    }

    // Edit keeps the current employee selectable even if filters would exclude them.
    if ($isAttendanceEdit && filled($this->data['employeeId'] ?? null)) {
        $currentId = (int) $this->data['employeeId'];
        $hasCurrent = collect($employeeOptions)->contains(
            fn (array $opt): bool => (int) $opt['id'] === $currentId
        );
        if (! $hasCurrent) {
            $employee = \App\Models\HrmsEmployee::query()->find($currentId);
            if ($employee) {
                array_unshift($employeeOptions, [
                    'id' => $employee->id,
                    'name' => ($employee->employeeCode ? $employee->employeeCode.' — ' : '').$employee->full_name,
                ]);
            }
        }
    }

    $designationPlaceholder = match (true) {
        ! $selectedTypeId => 'Select employment type first',
        $designationOptions === [] => 'No designations for this employment type',
        default => 'Select designation',
    };

    $employeePlaceholder = match (true) {
        ! $selectedTypeId => 'Select employment type first',
        $selectedDesignation === '' => 'Select designation first',
        $employeeOptions === [] => 'No employees for this employment type / designation',
        default => 'Select employee',
    };
    $employeeCascadeDisabled = $isAttendanceEdit || ! $selectedTypeId || $selectedDesignation === '';
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    {{-- Employment type → designation → employee → wing (same cascade loader as employee create). --}}
    <div class="{{ $twoCol }} min-w-0">
        <x-reusable-dropdown
            wireModel="data.employeeTypeId"
            label="Employment type"
            :required="true"
            errorKey="data.employeeTypeId"
            placeholder="Select employment type"
            :options="$employmentTypeOptions"
            :disabled="$isAttendanceEdit"
            :reactive="true"
            :initialValue="filled($this->data['employeeTypeId'] ?? null) ? (string) $this->data['employeeTypeId'] : null"
            colSpan=""
        />
        @unless($isAttendanceEdit)
            <x-hrms.field-loading-overlay wireTarget="data.employeeTypeId" />
        @endunless
    </div>

    <div
        wire:key="attendance-designation-{{ md5((string) $selectedTypeId) }}"
        class="{{ $twoCol }}"
    >
        <div
            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
            wire:target="data.employeeTypeId"
        >
            <x-reusable-dropdown
                wireModel="data.employeeTitle"
                label="Designation"
                :required="true"
                errorKey="data.employeeTitle"
                :placeholder="$designationPlaceholder"
                :options="$designationOptions"
                :disabled="$isAttendanceEdit || ! $selectedTypeId"
                :reactive="true"
                :initialValue="$selectedDesignation !== '' ? $selectedDesignation : null"
                colSpan="col-span-12"
            />
        </div>
        @unless($isAttendanceEdit)
            <x-hrms.field-loading-overlay wireTarget="data.employeeTitle" />
        @endunless
    </div>

    <div
        wire:key="attendance-employee-{{ md5(($selectedTypeId ?? '').'|'.$selectedDesignation) }}"
        class="{{ $twoCol }}"
    >
        <div
            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
            wire:target="data.employeeTypeId,data.employeeTitle"
        >
            <x-reusable-dropdown
                wireModel="data.employeeId"
                label="Employee"
                :required="true"
                errorKey="data.employeeId"
                :placeholder="$employeePlaceholder"
                :options="$employeeOptions"
                :disabled="$employeeCascadeDisabled"
                :reactive="true"
                :initialValue="filled($this->data['employeeId'] ?? null) ? (string) $this->data['employeeId'] : null"
                colSpan="col-span-12"
            />
        </div>
        @unless($isAttendanceEdit)
            <x-hrms.field-loading-overlay wireTarget="data.employeeId" />
        @endunless
    </div>

    <div
        wire:key="attendance-wing-{{ md5((string) ($this->data['employeeId'] ?? '').'|'.$wingDisplay) }}"
        class="{{ $twoCol }}"
    >
        <div
            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
            wire:target="data.employeeId,data.employeeTypeId,data.employeeTitle"
        >
            <label class="ti-form-label">Wing</label>
            <input
                type="text"
                readonly
                class="form-control bg-light cursor-default"
                style="padding: 0.6rem 0.75rem !important;"
                value="{{ $wingDisplay !== '' ? $wingDisplay : '—' }}"
            >
        </div>
        @unless($isAttendanceEdit)
            <x-hrms.field-loading-overlay wireTarget="data.employeeId" :eagerSelect="false" />
        @endunless
    </div>

    @if($isAttendanceEdit)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label class="ti-form-label">Date</label>
            <input
                type="text"
                readonly
                class="form-control bg-light cursor-default"
                style="padding: 0.6rem 0.75rem !important;"
                value="{{ $this->record->attendanceDate?->format('d-m-Y') ?? '—' }}"
            >
        </div>
    @else
        <x-reusable-date-picker
            wireModel="data.attendanceDate"
            label="Date"
            :required="true"
            errorKey="data.attendanceDate"
            placeholder="dd-mm-yyyy"
            maxDate="today"
            minDate=""
            colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
        />
    @endif

    <x-reusable-text-field
        wireModel="data.checkInTime"
        label="Check-in time"
        type="time"
        :required="false"
        errorKey="data.checkInTime"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <x-reusable-text-field
        wireModel="data.checkOutTime"
        label="Check-out time"
        type="time"
        :required="false"
        errorKey="data.checkOutTime"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-dropdown
        wireModel="data.attendanceTypeId"
        label="Status"
        :required="true"
        errorKey="data.attendanceTypeId"
        placeholder="Select Status"
        :options="$statusOptions"
        :initialValue="filled($this->data['attendanceTypeId'] ?? null) ? (string) $this->data['attendanceTypeId'] : null"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <div class="col-span-12">
        <div class="grid grid-cols-12 gap-x-6 gap-y-4">
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <label class="ti-form-label">Check-in note</label>
                <textarea
                    wire:model.defer="data.checkInNote"
                    rows="2"
                    class="form-control"
                    style="padding: 0.6rem 0.75rem !important;"
                    placeholder="Optional"
                ></textarea>
                @error('data.checkInNote')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <label class="ti-form-label">Check-out note</label>
                <textarea
                    wire:model.defer="data.checkOutNote"
                    rows="2"
                    class="form-control"
                    style="padding: 0.6rem 0.75rem !important;"
                    placeholder="Optional"
                ></textarea>
                @error('data.checkOutNote')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</div>
