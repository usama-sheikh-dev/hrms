@php
    use App\Models\HrmsEmployee;
    use App\Models\HrmsLeaveType;
    use App\Support\HrmsLeaveAccess;

    $showOnBehalfEmployeePicker = HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user());
    $isHrRecord = $showOnBehalfEmployeePicker;
    $isEdit = isset($this->record) && $this->record && $this->record->exists;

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

    $leaveTypeOptions = HrmsLeaveType::query()
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'maxDays'])
        ->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
        ])
        ->values()
        ->all();
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    @if($isHrRecord)
        <div class="col-span-12 text-sm text-slate-600 mb-1">
            Enter leave on behalf of an employee. The record is saved as <strong>approved</strong> and appears in leave reports and attendance.
        </div>
    @endif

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

    <x-reusable-dropdown
        wireModel="data.leaveTypeId"
        label="Leave type"
        :required="true"
        errorKey="data.leaveTypeId"
        placeholder="Select type"
        :options="$leaveTypeOptions"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-date-picker
        wireModel="data.startDate"
        label="From date"
        :required="true"
        errorKey="data.startDate"
        placeholder="dd-mm-yyyy"
        maxDate=""
        minDate=""
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-date-picker
        wireModel="data.endDate"
        label="To date"
        :required="true"
        errorKey="data.endDate"
        placeholder="dd-mm-yyyy"
        maxDate=""
        minDate=""
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <div class="col-span-12">
        <label class="ti-form-label">Reason / details <span class="text-danger">*</span></label>
        <textarea
            wire:model.defer="data.reason"
            rows="4"
            class="form-control"
            style="padding: 0.6rem 0.75rem !important;"
            placeholder="Purpose of leave, hospital name, contact while away, etc."
            required
        ></textarea>
        @error('data.reason')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>

    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">Supporting document</label>
        <input
            type="file"
            class="form-control"
            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
            x-on:change="$wire.set('data.attachmentFileName', $event.target.files[0]?.name ?? '')"
        />
        <p class="text-sm text-textmuted mt-1 mb-0">Optional — e.g. medical certificate (PDF or image).</p>
        @if(filled($data['attachmentFileName'] ?? null))
            <p class="text-sm text-slate-600 mt-1 mb-0">
                <i class="ri-attachment-2"></i> Selected: {{ $data['attachmentFileName'] }}
            </p>
        @endif
    </div>
</div>
