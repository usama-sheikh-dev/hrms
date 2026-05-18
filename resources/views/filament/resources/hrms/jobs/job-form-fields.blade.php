{{-- Job posting fields — matches HRMS ti-form / grid pattern. --}}
@php
    use App\Models\HrmsDepartment;
    use App\Models\HrmsJob;

    $jobDepartmentOptions = HrmsDepartment::query()
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name']);

    $jobStatusOptions = HrmsJob::STATUSES;
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <x-reusable-text-field
        wireModel="data.title"
        label="Job title"
        :required="true"
        errorKey="data.title"
        placeholder="e.g. Senior Training Officer"
        :maxlength="150"
        colSpan="xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12"
    />
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Department <span class="text-danger">*</span></label>
        <select wire:model.live="data.departmentId" class="ti-form-select w-full @error('data.departmentId') border-danger @enderror">
            <option value="">Select department…</option>
            @foreach($jobDepartmentOptions as $dept)
                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
            @endforeach
        </select>
        @error('data.departmentId')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
    <x-reusable-text-field
        wireModel="data.experienceLevel"
        label="Experience level"
        :required="false"
        errorKey="data.experienceLevel"
        placeholder="Entry, Mid, Senior…"
        :maxlength="50"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Openings</label>
        <input type="number" min="1" max="9999" wire:model.live="data.positionsCount" class="form-control w-full @error('data.positionsCount') border-danger @enderror" />
        @error('data.positionsCount')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Status</label>
        <select wire:model.live="data.status" class="ti-form-select w-full @error('data.status') border-danger @enderror">
            @foreach($jobStatusOptions as $st)
                <option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>
        @error('data.status')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">Description</label>
        <textarea wire:model.live="data.description" rows="4" class="form-control w-full" placeholder="Role summary…"></textarea>
        @error('data.description')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">Requirements</label>
        <textarea wire:model.live="data.requirements" rows="4" class="form-control w-full" placeholder="Skills, education, certifications…"></textarea>
        @error('data.requirements')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
</div>
