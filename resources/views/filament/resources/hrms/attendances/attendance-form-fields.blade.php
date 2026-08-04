@php
    use App\Models\HrmsEmployee;
    use App\Support\HrmsAdPortalAccess;
    use App\Support\HrmsAttendanceFormOptions;
    use App\Support\HrmsAttendanceStatuses;

    $isAttendanceEdit = isset($this->record) && $this->record && $this->record->exists;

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

    $statusOptions = HrmsAttendanceStatuses::typeOptions(includeAll: false);

    $wingOptions = HrmsAttendanceFormOptions::wingOptions();
    $selectedWing = trim((string) ($this->data['wing'] ?? ''));
    $designationOptions = $selectedWing !== ''
        ? HrmsAttendanceFormOptions::designationOptions($selectedWing)
        : [];
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <x-reusable-dropdown
        wireModel="data.wing"
        label="Wing"
        :required="true"
        errorKey="data.wing"
        placeholder="Select wing"
        :options="$wingOptions"
        :reactive="true"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <div
        wire:key="attendance-designation-{{ md5($selectedWing) }}"
        class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    >
        <x-reusable-dropdown
            wireModel="data.employeeTitle"
            label="Designation"
            :required="true"
            errorKey="data.employeeTitle"
            :placeholder="$selectedWing === '' ? 'Select wing first' : 'Select designation'"
            :options="$designationOptions"
            :disabled="$selectedWing === ''"
            colSpan="col-span-12"
        />
    </div>

    <x-reusable-dropdown
        wireModel="data.employeeId"
        label="Employee"
        :required="true"
        errorKey="data.employeeId"
        placeholder="Select employee"
        :options="$employeeOptions"
        :disabled="$isAttendanceEdit"
        :reactive="true"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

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
            maxDate=""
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
        placeholder="Select status"
        :options="$statusOptions"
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

