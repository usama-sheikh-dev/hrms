@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-slate-50/50 p-3',
    'stackClass' => 'space-y-2',
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $educationRows = $employee->relationLoaded('educations')
        ? $employee->educations
        : $employee->educations()->with(['qualification', 'specializations', 'technicalQualifications'])->get();

    $hasLegacyEducation = filled($employee->qualificationId)
        || filled($employee->degreeName)
        || filled($employee->specialization)
        || filled($employee->technicalQualification);
@endphp

@if($educationRows->isNotEmpty())
    <div class="{{ $stackClass }}">
        @foreach($educationRows as $education)
            <div class="{{ $cardClass }}" wire:key="view-education-{{ $education->getKey() }}">
                <dl class="{{ $fieldGrid }}">
                    <x-hrms.detail-field :label="__('Highest Qualification')" :value="$education->qualification?->name" />
                    <x-hrms.detail-field :label="__('Name of Degree')" :value="$education->degreeName" />
                    <x-hrms.detail-field :label="__('Specialization')" :value="$education->specializationLabel()" />
                    <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$education->technicalQualificationLabel()" col-span="2" />
                </dl>
            </div>
        @endforeach
    </div>
@elseif($hasLegacyEducation)
    <dl class="{{ $fieldGrid }}">
        <x-hrms.detail-field :label="__('Highest Qualification')" :value="$employee->hrQualification?->name" />
        <x-hrms.detail-field :label="__('Name of Degree')" :value="$employee->degreeName" />
        <x-hrms.detail-field :label="__('Specialization')" :value="$employee->specialization" />
        <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$employee->technicalQualification" col-span="2" />
    </dl>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No education records recorded yet.') }}</p>
@endif
