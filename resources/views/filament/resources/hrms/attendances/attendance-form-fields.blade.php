@php
    use App\Models\HrmsEmployee;

    $isAttendanceEdit = isset($this->record) && $this->record && $this->record->exists;

    $employeeOptions = HrmsEmployee::query()
        ->where('isActive', true)
        ->where('status', 'active')
        ->orderBy('lastName')
        ->orderBy('firstName')
        ->get(['id', 'firstName', 'lastName', 'employeeCode'])
        ->map(fn ($e) => [
            'id' => $e->id,
            'name' => ($e->employeeCode ? $e->employeeCode.' — ' : '').trim($e->firstName.' '.$e->lastName),
        ])
        ->values()
        ->all();

    $statusOptions = [
        ['id' => 'present', 'name' => 'Present'],
        ['id' => 'absent', 'name' => 'Absent'],
        ['id' => 'late', 'name' => 'Late'],
        ['id' => 'half_day', 'name' => 'Half day'],
        ['id' => 'on_leave', 'name' => 'On leave'],
    ];
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <x-reusable-dropdown
        wireModel="data.employeeId"
        label="Employee"
        :required="true"
        errorKey="data.employeeId"
        placeholder="Select employee"
        :options="$employeeOptions"
        :disabled="$isAttendanceEdit"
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
        :required="false"
        errorKey="data.checkInTime"
        placeholder="09:15"
        :maxlength="8"
        infoText="24-hour format (HH:MM or HH:MM:SS). Leave empty for absent / on-leave only."
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <x-reusable-text-field
        wireModel="data.checkOutTime"
        label="Check-out time"
        :required="false"
        errorKey="data.checkOutTime"
        placeholder="17:30"
        :maxlength="8"
        infoText="Total hours are calculated when both times are set."
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-dropdown
        wireModel="data.status"
        label="Status"
        :required="true"
        errorKey="data.status"
        placeholder="Select status"
        :options="$statusOptions"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <div class="col-span-12">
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
    <div class="col-span-12">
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
