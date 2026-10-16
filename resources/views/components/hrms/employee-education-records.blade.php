@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-white p-3',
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
            @php
                $specializationNames = $education->specializationNames();
                $technicalNames = $education->technicalQualificationNames();
            @endphp
            <div class="{{ $cardClass }}" wire:key="view-education-{{ $education->getKey() }}">
                <dl class="{{ $fieldGrid }}">
                    <x-hrms.detail-field :label="__('Highest Qualification')" :value="$education->qualification?->name" />
                    <x-hrms.detail-field :label="__('Name of Degree')" :value="$education->degreeName" />
                    <x-hrms.detail-field :label="__('Specialization')">
                        @if($specializationNames !== [])
                            @foreach($specializationNames as $index => $name)
                                <span @class(['block', 'mt-0.5' => $index > 0])>{{ $index + 1 }}- {{ $name }}</span>
                            @endforeach
                        @else
                            {{ __('N/A') }}
                        @endif
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Technical Qualification / Courses')">
                        @if($technicalNames !== [])
                            @foreach($technicalNames as $index => $name)
                                <span @class(['block', 'mt-0.5' => $index > 0])>{{ $index + 1 }}- {{ $name }}</span>
                            @endforeach
                        @else
                            {{ __('N/A') }}
                        @endif
                    </x-hrms.detail-field>
                </dl>
            </div>
        @endforeach
    </div>
@elseif($hasLegacyEducation)
    @php
        $legacySpecialization = filled($employee->specialization) ? [(string) $employee->specialization] : [];
        $legacyTechnical = filled($employee->technicalQualification) ? [(string) $employee->technicalQualification] : [];
    @endphp
    <dl class="{{ $fieldGrid }}">
        <x-hrms.detail-field :label="__('Highest Qualification')" :value="$employee->hrQualification?->name" />
        <x-hrms.detail-field :label="__('Name of Degree')" :value="$employee->degreeName" />
        <x-hrms.detail-field :label="__('Specialization')">
            @if($legacySpecialization !== [])
                @foreach($legacySpecialization as $index => $name)
                    <span @class(['block', 'mt-0.5' => $index > 0])>{{ $index + 1 }}- {{ $name }}</span>
                @endforeach
            @else
                {{ __('N/A') }}
            @endif
        </x-hrms.detail-field>
        <x-hrms.detail-field :label="__('Technical Qualification / Courses')">
            @if($legacyTechnical !== [])
                @foreach($legacyTechnical as $index => $name)
                    <span @class(['block', 'mt-0.5' => $index > 0])>{{ $index + 1 }}- {{ $name }}</span>
                @endforeach
            @else
                {{ __('N/A') }}
            @endif
        </x-hrms.detail-field>
    </dl>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No education records recorded yet.') }}</p>
@endif
