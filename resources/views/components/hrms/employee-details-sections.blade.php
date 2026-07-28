@props([
    'employee',
    'roleLabel' => '—',
    'placementSteps' => [],
    /** cards = separate panels (admin employee view, Wings-style); unified = single card (profile & ESS) */
    'layout' => 'unified',
    /** When set, used in the hero heading instead of full_name (e.g. admin view page). */
    'headingName' => null,
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $yesNoLabel = fn (?string $value): string => match ($value) {
        'yes' => __('Yes'),
        'no' => __('No'),
        default => '—',
    };
    $maritalStatusLabel = fn (?string $value): string => match ($value) {
        'married', 'yes' => __('Married'),
        'single', 'no' => __('Single'),
        default => '—',
    };
    $personalFields = [
        ['label' => __("Father's name"), 'value' => $employee->fatherName],
        ['label' => __('Marital status'), 'value' => $maritalStatusLabel($employee->maritalStatus)],
        ['label' => __('Spouse Name'), 'value' => $employee->spouseName, 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true)],
        ['label' => __('Whether spouse is in-service?'), 'value' => $yesNoLabel($employee->spouseInService), 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true)],
        ['label' => __('Name of department with city'), 'value' => $employee->spouseDepartment, 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true) && $employee->spouseInService === 'yes'],
        ['label' => __('Mobile Number'), 'value' => $employee->phone],
        ['label' => __('Office Phone No. (If any)'), 'value' => $employee->officePhone],
        ['label' => __('Emergency contact number'), 'value' => $employee->emergencyContactNumber],
        ['label' => __('Emergency contact name'), 'value' => $employee->emergencyContactName],
        ['label' => __('Emergency contact relationship'), 'value' => $employee->emergencyContactRelationship],
        ['label' => __('Dual Nationality'), 'value' => $yesNoLabel($employee->dualNationality)],
        ['label' => __('Name of the Country'), 'value' => $employee->dualNationalityCountry, 'visible' => $employee->dualNationality === 'yes'],
        ['label' => __('CNIC No.'), 'value' => $employee->cnic],
        ['label' => __('Passport No. (Optional)'), 'value' => $employee->passportNo],
        ['label' => __('Domicile (Province)'), 'value' => $employee->domicileProvince?->provinceName],
        ['label' => __('Domicile (District)'), 'value' => $employee->domicileDistrict?->districtName],
        ['label' => __('Place of Birth'), 'value' => $employee->placeOfBirth],
        ['label' => __('Date of Birth'), 'value' => $employee->dateOfBirth?->format('d-m-Y') ?? '—'],
        ['label' => __('Gender'), 'value' => $employee->gender ? ucfirst($employee->gender) : '—'],
        ['label' => __('Blood group'), 'value' => $employee->bloodGroup],
        ['label' => __('Bank / Branch Name'), 'value' => $employee->bankBranchName],
        ['label' => __('Title of Account'), 'value' => $employee->accountTitle],
        ['label' => __('Account Number (IBAN)'), 'value' => $employee->accountNumberIban],
    ];
    $positionLabel = $employee->designation
        ? trim($employee->designation->name.(filled($employee->designation->payScaleGrade) ? ' — '.$employee->designation->payScaleGrade : ''))
        : $employee->position?->name;
    $isActive = $employee->isActive && $employee->status === 'active';
    $statusClasses = $isActive
        ? 'badge bg-success/10 text-success'
        : 'badge bg-secondary/10 text-secondary';
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $profileUrl = filled($employee->profilePhoto)
        ? asset('storage/'.$employee->profilePhoto)
        : null;
    $placementPath = \App\Support\HrmsEmployeeOrgPlacement::formatPlacementPath(
        $employee->orgHeadId,
        $employee->orgRegionalOfficeId ?? null,
        $employee->orgSubOfficeId ?? null,
        $employee->orgWingId,
        $employee->orgSectionId,
        $employee->orgSubSection1Id,
        $employee->orgSubSection2Id,
    );
    $fieldGrid = 'hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-8 gap-y-5';
    $fieldGridBasic = 'hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5';
    $heroName = filled($headingName) ? $headingName : ($employee->full_name ?: '—');
    $employeeTypeTerms = \App\Support\HrmsEmployeeTypeTerms::resolveForEmployee($employee);
    $employeeTypeDuration = $employeeTypeTerms['duration'] ?? $employee->duration;
    $employeeTypeEndDate = filled($employeeTypeTerms['dateOfRetirement'] ?? null)
        ? \Carbon\Carbon::parse($employeeTypeTerms['dateOfRetirement'])->format('M j, Y')
        : ($employee->dateOfRetirement?->format('M j, Y') ?? '—');
    $employmentEnd = \App\Support\HrmsEmployeeEmploymentEnd::summarize($employee);
    $employmentEndsIn = $employmentEnd['label'];
    $employmentEndsBadgeClasses = $employmentEnd['badgeClasses'];
@endphp

@if($layout === 'cards')
    <div class="grid grid-cols-12 gap-5 hrms-employee-view-sections">
        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Basic Information') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <dl class="{{ $fieldGridBasic }}">
                        <x-hrms.detail-field :label="__('Name')" col-span="2">
                            <div class="break-words">{{ $heroName }}</div>
                            @if(filled($employee->employeeCode))
                                <div class="hrms-detail-value-meta mt-1">{{ $employee->employeeCode }}</div>
                            @endif
                        </x-hrms.detail-field>
                        <x-hrms.detail-field :label="__('Email')">
                            @if(filled($employee->email))
                                <a href="mailto:{{ $employee->email }}" class="text-primary hover:underline break-all">{{ $employee->email }}</a>
                            @else
                                —
                            @endif
                        </x-hrms.detail-field>
                        <x-hrms.detail-field :label="__('Designation')" :value="$positionLabel" />
                        <x-hrms.detail-field :label="__('Employee type')" :value="$employee->employeeType?->name" />
                        <x-hrms.detail-field :label="__('Status')">
                            <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                        </x-hrms.detail-field>
                        <x-hrms.detail-field :label="__('Joining date')">
                            {{ $employee->joiningDate?->format('M j, Y') ?? '—' }}
                        </x-hrms.detail-field>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Personal information') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <dl class="{{ $fieldGrid }}">
                        @foreach($personalFields as $field)
                            @if(! array_key_exists('visible', $field) || $field['visible'])
                                <x-hrms.detail-field :label="$field['label']" :value="$field['value']" />
                            @endif
                        @endforeach
                        <x-hrms.detail-field :label="__('Residential / postal address')" col-span="2">{{ $employee->address ?: '—' }}</x-hrms.detail-field>
                        <x-hrms.detail-field :label="__('Permanent address')" col-span="2">{{ $employee->permanentAddress ?: '—' }}</x-hrms.detail-field>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Employment information') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <dl class="{{ $fieldGrid }} mb-4">
                        <x-hrms.detail-field :label="__('Employee code')" :value="$employee->employeeCode" />
                        <x-hrms.detail-field :label="__('NAVTTC role')" :value="$roleLabel" />
                        <x-hrms.detail-field :label="__('Designation / post')" :value="$positionLabel" />
                        <x-hrms.detail-field :label="__('Employee type')" :value="$employee->employeeType?->name" />
                        <x-hrms.detail-field :label="__('Joining date')">
                            {{ $employee->joiningDate?->format('M j, Y') ?? '—' }}
                        </x-hrms.detail-field>
                        <x-hrms.detail-field :label="__('Employment ends in')">
                            @if(filled($employmentEndsBadgeClasses))
                                <span class="{{ $employmentEndsBadgeClasses }}">{{ $employmentEndsIn }}</span>
                            @else
                                {{ $employmentEndsIn }}
                            @endif
                        </x-hrms.detail-field>
                        <x-hrms.detail-field :label="__('Duration (remaining)')" :value="$employeeTypeDuration" />
                        <x-hrms.detail-field :label="__('End date')">{{ $employeeTypeEndDate }}</x-hrms.detail-field>
                    </dl>
                    @if(filled($placementPath))
                        <p class="hrms-hierarchy-path mb-0 break-words">{{ $placementPath }}</p>
                    @elseif(count($placementSteps) > 0)
                        <ol class="hrms-employee-org-steps list-none ps-0 mb-0">
                            @foreach($placementSteps as $step)
                                <li class="hrms-employee-org-steps__item">
                                    <span class="hrms-employee-org-steps__label">{{ $step['label'] }}</span>
                                    <span class="hrms-employee-org-steps__value">{{ $step['name'] }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </div>

        @if(filled($placementPath) && count($placementSteps) > 0)
            <div class="col-span-12">
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                    <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                        <h5 class="box-title mb-0 font-semibold">{{ __('Hierarchy') }}</h5>
                    </div>
                    <div class="box-body px-4 py-4 md:px-5">
                        <p class="hrms-hierarchy-path mb-0 break-words">{{ $placementPath }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Service history') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <x-hrms.employee-record-history-tables :employee="$employee" />
                    @if($employee->serviceRecords->isEmpty() && $employee->disciplinaryActions->isEmpty() && $employee->transfers->isEmpty() && $employee->appointmentPeriods->isEmpty() && $employee->deputations->isEmpty())
                        <p class="text-sm text-slate-500 mb-0">{{ __('No service records recorded yet.') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Education') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    @php
                        $educationRows = $employee->relationLoaded('educations')
                            ? $employee->educations
                            : $employee->educations()->with('qualification')->get();
                    @endphp
                    @if($educationRows->isNotEmpty())
                        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0">
                            <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full">
                                <thead class="bg-light border-b border-defaultborder">
                                    <tr>
                                        <th class="text-start text-defaulttextcolor">{{ __('Highest Qualification') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('Name of Degree') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('Specialization') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('Technical Qualification / Courses') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($educationRows as $education)
                                        <tr>
                                            <td class="text-start font-medium text-slate-800">{{ $education->qualification?->name ?: '—' }}</td>
                                            <td class="text-start text-slate-600">{{ $education->degreeName ?: '—' }}</td>
                                            <td class="text-start text-slate-600">{{ $education->specialization ?: '—' }}</td>
                                            <td class="text-start text-slate-600">{{ $education->technicalQualification ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <dl class="{{ $fieldGrid }}">
                            <x-hrms.detail-field :label="__('Highest Qualification')" :value="$employee->hrQualification?->name" />
                            <x-hrms.detail-field :label="__('Name of Degree')" :value="$employee->degreeName" />
                            <x-hrms.detail-field :label="__('Specialization')" :value="$employee->specialization" />
                            <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$employee->technicalQualification" col-span="2" />
                        </dl>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Documents') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    @if($employee->documents->isNotEmpty())
                        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0">
                            <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full">
                                <thead class="bg-light border-b border-defaultborder">
                                    <tr>
                                        <th class="text-start text-defaulttextcolor">{{ __('Document type') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('File name') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('Uploaded') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employee->documents as $doc)
                                        <tr>
                                            <td class="text-start font-medium text-slate-800">{{ $doc->documentType }}</td>
                                            <td class="text-start text-slate-600">{{ $doc->fileName }}</td>
                                            <td class="text-start text-slate-600">{{ $doc->createdAt?->format('M j, Y') ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-sm text-slate-500 mb-0">{{ __('No documents uploaded.') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Trainings') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    @if($employee->trainings->isNotEmpty())
                        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0">
                            <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full">
                                <thead class="bg-light border-b border-defaultborder">
                                    <tr>
                                        <th class="text-start text-defaulttextcolor">{{ __('Title') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('Local / Foreign') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('Organized by') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('Country / City') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('From') }}</th>
                                        <th class="text-start text-defaulttextcolor">{{ __('To') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employee->trainings as $training)
                                        <tr>
                                            <td class="text-start font-medium text-slate-800">{{ $training->title }}</td>
                                            <td class="text-start text-slate-600">{{ $training->locationTypeLabel() }}</td>
                                            <td class="text-start text-slate-600">{{ $training->organizedBy ?: '—' }}</td>
                                            <td class="text-start text-slate-600">{{ $training->countryCity ?: '—' }}</td>
                                            <td class="text-start text-slate-600">{{ $training->dateFrom?->format('d-m-Y') ?? '—' }}</td>
                                            <td class="text-start text-slate-600">{{ $training->dateTo?->format('d-m-Y') ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-sm text-slate-500 mb-0">{{ __('No trainings recorded.') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@else
    <div class="hrms-employee-details-unified box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
        {{-- Hero (profile / ESS compact views) --}}
        <div class="hrms-employee-details-unified__hero px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6">
                @if($profileUrl)
                    <img src="{{ $profileUrl }}" alt="" class="hrms-employee-view-summary__photo shrink-0" />
                @else
                    <div class="hrms-employee-view-summary__photo hrms-employee-view-summary__photo--placeholder shrink-0">
                        <i class="ri-user-line" aria-hidden="true"></i>
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-3 mb-1">
                        <h2 class="hrms-employee-view-summary__name mb-0">{{ $heroName }}</h2>
                        <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                    </div>
                    @if(filled($employee->employeeCode))
                        <p class="hrms-employee-view-summary__code mb-2">
                            <code>{{ $employee->employeeCode }}</code>
                        </p>
                    @endif
                    @if(filled($employee->email))
                        <p class="text-sm text-slate-600 mb-0">
                            <i class="ri-mail-line me-1 align-middle text-slate-400"></i>
                            <a href="mailto:{{ $employee->email }}" class="text-primary hover:underline break-all">{{ $employee->email }}</a>
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Personal --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Personal information') }}</h3>
            <dl class="{{ $fieldGrid }}">
                @foreach($personalFields as $field)
                    @if(! array_key_exists('visible', $field) || $field['visible'])
                        <x-hrms.detail-field :label="$field['label']" :value="$field['value']" />
                    @endif
                @endforeach
                <x-hrms.detail-field :label="__('Residential / postal address')" col-span="2">{{ $employee->address ?: '—' }}</x-hrms.detail-field>
                <x-hrms.detail-field :label="__('Permanent address')" col-span="2">{{ $employee->permanentAddress ?: '—' }}</x-hrms.detail-field>
            </dl>
        </div>

        {{-- Employment --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Employment information') }}</h3>
            <dl class="{{ $fieldGrid }} mb-4">
                <x-hrms.detail-field :label="__('NAVTTC role')" :value="$roleLabel" />
                <x-hrms.detail-field :label="__('Designation')" :value="$positionLabel" />
                <x-hrms.detail-field :label="__('Employee type')" :value="$employee->employeeType?->name" />
                <x-hrms.detail-field :label="__('Joining date')">
                    {{ $employee->joiningDate?->format('M j, Y') ?? '—' }}
                </x-hrms.detail-field>
                <x-hrms.detail-field :label="__('Employment ends in')">
                    @if(filled($employmentEndsBadgeClasses))
                        <span class="{{ $employmentEndsBadgeClasses }}">{{ $employmentEndsIn }}</span>
                    @else
                        {{ $employmentEndsIn }}
                    @endif
                </x-hrms.detail-field>
                <x-hrms.detail-field :label="__('Duration (remaining)')" :value="$employeeTypeDuration" />
                <x-hrms.detail-field :label="__('End date')">{{ $employeeTypeEndDate }}</x-hrms.detail-field>
            </dl>
            @if(filled($placementPath))
                <dl class="{{ $fieldGrid }} mb-4">
                    <x-hrms.detail-field :label="__('Organogram path')" col-span="2">{{ $placementPath }}</x-hrms.detail-field>
                </dl>
            @endif
            @if(count($placementSteps) > 0)
                <ol class="hrms-employee-org-steps list-none ps-0 mb-0 max-w-3xl">
                    @foreach($placementSteps as $step)
                        <li class="hrms-employee-org-steps__item">
                            <span class="hrms-employee-org-steps__label">{{ $step['label'] }}</span>
                            <span class="hrms-employee-org-steps__value">{{ $step['name'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @elseif(! filled($placementPath))
                <p class="text-sm text-slate-500 mb-0">{{ __('No organogram placement recorded.') }}</p>
            @endif
        </div>

        {{-- Service history --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Service history') }}</h3>
            <x-hrms.employee-record-history-tables :employee="$employee" />
            @if($employee->serviceRecords->isEmpty() && $employee->disciplinaryActions->isEmpty() && $employee->transfers->isEmpty() && $employee->appointmentPeriods->isEmpty() && $employee->deputations->isEmpty())
                <p class="text-sm text-slate-500 mb-0">{{ __('No service records recorded yet.') }}</p>
            @endif
        </div>

        {{-- Education --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Education') }}</h3>
            @php
                $educationRowsUnified = $employee->relationLoaded('educations')
                    ? $employee->educations
                    : $employee->educations()->with('qualification')->get();
            @endphp
            @if($educationRowsUnified->isNotEmpty())
                <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full mb-0">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Highest Qualification') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Name of Degree') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Specialization') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Technical Qualification / Courses') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($educationRowsUnified as $education)
                                <tr>
                                    <td class="text-start font-medium text-slate-800 px-4 py-3">{{ $education->qualification?->name ?: '—' }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $education->degreeName ?: '—' }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $education->specialization ?: '—' }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $education->technicalQualification ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <dl class="{{ $fieldGrid }}">
                    <x-hrms.detail-field :label="__('Highest Qualification')" :value="$employee->hrQualification?->name" />
                    <x-hrms.detail-field :label="__('Name of Degree')" :value="$employee->degreeName" />
                    <x-hrms.detail-field :label="__('Specialization')" :value="$employee->specialization" />
                    <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$employee->technicalQualification" />
                </dl>
            @endif
        </div>

        {{-- Documents --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Documents') }}</h3>
            @if($employee->documents->isNotEmpty())
                <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full mb-0">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Document type') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('File name') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Uploaded') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employee->documents as $doc)
                                <tr>
                                    <td class="text-start font-medium text-slate-800 px-4 py-3">{{ $doc->documentType }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $doc->fileName }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $doc->createdAt?->format('M j, Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No documents uploaded.') }}</p>
            @endif
        </div>

        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-t border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Trainings') }}</h3>
            @if($employee->trainings->isNotEmpty())
                <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full mb-0">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Title') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Local / Foreign') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Organized by') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('Country / City') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('From') }}</th>
                                <th class="text-start text-defaulttextcolor px-4 py-3">{{ __('To') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employee->trainings as $training)
                                <tr>
                                    <td class="text-start font-medium text-slate-800 px-4 py-3">{{ $training->title }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $training->locationTypeLabel() }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $training->organizedBy ?: '—' }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $training->countryCity ?: '—' }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $training->dateFrom?->format('d-m-Y') ?? '—' }}</td>
                                    <td class="text-start text-slate-600 px-4 py-3">{{ $training->dateTo?->format('d-m-Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No trainings recorded.') }}</p>
            @endif
        </div>
    </div>
@endif
