{{-- Job posting — wireframe-aligned JD, publish channels, application email. --}}
@php
    use App\Models\HrmsDepartment;
    use App\Models\HrmsJob;
    use App\Support\HrmsJobPosting;

    $jobDepartmentOptions = HrmsDepartment::query()
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name']);

    $publishChannels = HrmsJobPosting::publishChannelOptions();
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <p class="col-span-12 text-sm font-semibold text-slate-700 uppercase tracking-wide mb-0">Position details</p>

    <x-reusable-text-field
        wireModel="data.title"
        label="Job title"
        :required="true"
        errorKey="data.title"
        placeholder="e.g. Senior Training Officer"
        :maxlength="150"
        colSpan="xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12"
    />
    <x-reusable-text-field
        wireModel="data.jobCode"
        label="Reference code"
        :required="false"
        errorKey="data.jobCode"
        placeholder="Auto-generated if empty"
        :maxlength="40"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Centre / department <span class="text-danger">*</span></label>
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
        wireModel="data.bps"
        label="BPS scale"
        :required="true"
        errorKey="data.bps"
        placeholder="e.g. 17"
        :maxlength="20"
        colSpan="xl:col-span-4 lg:col-span-4 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <div class="xl:col-span-4 lg:col-span-4 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Vacancies <span class="text-danger">*</span></label>
        <input type="number" min="1" max="9999" wire:model.live="data.positionsCount" class="form-control w-full @error('data.positionsCount') border-danger @enderror" />
        @error('data.positionsCount')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
    <div class="xl:col-span-4 lg:col-span-4 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Closing date <span class="text-danger">*</span></label>
        <input type="date" wire:model.live="data.closesAt" class="form-control w-full @error('data.closesAt') border-danger @enderror" />
        @error('data.closesAt')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
    <x-reusable-text-field
        wireModel="data.location"
        label="Location"
        errorKey="data.location"
        placeholder="Islamabad (HQ)"
        :maxlength="150"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Appointment mode</label>
        <select wire:model.live="data.employmentType" class="ti-form-select w-full">
            @foreach(HrmsJobPosting::EMPLOYMENT_TYPES as $opt)
                <option value="{{ $opt }}">{{ $opt }}</option>
            @endforeach
        </select>
    </div>
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Experience level</label>
        <select wire:model.live="data.experienceLevel" class="ti-form-select w-full">
            @foreach(HrmsJobPosting::EXPERIENCE_LEVELS as $opt)
                <option value="{{ $opt }}">{{ $opt }}</option>
            @endforeach
        </select>
    </div>
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-2 block">Minimum experience (years)</label>
        <input type="number" min="0" max="50" wire:model.live="data.minimumExperienceYears" class="form-control w-full" placeholder="Optional" />
    </div>

    <p class="col-span-12 text-sm font-semibold text-slate-700 uppercase tracking-wide mb-0 mt-2">Job description</p>

    @foreach([
        ['summary', 'Overview / summary', 3],
        ['responsibilities', 'Key responsibilities', 5],
        ['requirements', 'Requirements', 5],
        ['qualifications', 'Qualifications', 4],
        ['preferredSkills', 'Preferred skills', 3],
        ['benefits', 'Benefits', 3],
    ] as [$field, $label, $rows])
        <div class="col-span-12">
            <label class="ti-form-label mb-2 block">{{ $label }}</label>
            <textarea wire:model.live="data.{{ $field }}" rows="{{ $rows }}" class="form-control w-full @error('data.'.$field) border-danger @enderror"></textarea>
            @error('data.'.$field)
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>
    @endforeach

    <p class="col-span-12 text-sm font-semibold text-slate-700 uppercase tracking-wide mb-0 mt-2">Publishing</p>

    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">Application email</label>
        <input type="email" wire:model.live="data.applicationEmail" class="form-control w-full @error('data.applicationEmail') border-danger @enderror" placeholder="careers@navttc.gov.pk" />
        <p class="text-xs text-slate-500 mt-1">Where candidates send applications for published postings.</p>
        @error('data.applicationEmail')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">Application instructions</label>
        <textarea wire:model.live="data.applicationInstructions" rows="3" class="form-control w-full"></textarea>
    </div>

    <div class="col-span-12">
        <p class="ti-form-label mb-2">Publish channels</p>
        <ul class="list-none p-0 m-0 space-y-2">
            @foreach($publishChannels as $ch)
                <li class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50/80">
                    <input
                        type="checkbox"
                        id="pub-{{ $ch['key'] }}"
                        wire:model.live="data.{{ $ch['field'] }}"
                        class="mt-1 form-check-input"
                    />
                    <label for="pub-{{ $ch['key'] }}" class="mb-0 cursor-pointer flex-1">
                        <span class="font-medium text-slate-800 block">{{ $ch['label'] }}</span>
                        <span class="text-xs text-slate-500">{{ $ch['hint'] }}</span>
                    </label>
                </li>
            @endforeach
        </ul>
        @error('data.publishChannelJobPortal')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
        @enderror
    </div>
</div>
