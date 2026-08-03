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
        ['label' => __('Chronic Disease (if any)'), 'value' => $employee->chronicDisease],
        [
            'label' => __('Inactive Reason'),
            'value' => $employee->inactiveReason,
            'visible' => ! $employee->isCurrentlyActive() && filled($employee->inactiveReason),
        ],
        [
            'label' => __('Inactive Date'),
            'value' => $employee->inactiveDate?->format('d-m-Y'),
            'visible' => ! $employee->isCurrentlyActive() && filled($employee->inactiveDate),
        ],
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
    $fieldGrid = 'grid grid-cols-12 gap-4';
    $fieldGridBasic = 'grid grid-cols-12 gap-4';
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
    <div class="grid grid-cols-12 gap-x-6 hrms-employee-view-sections">
        <div class="col-span-12">
            <div class="box">
                <div class="box-header">
                    <div class="box-title">{{ __('Basic Information') }}</div>
                </div>
                <div class="box-body">
                    <div class="{{ $fieldGridBasic }}">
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
                    </div>
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box mt-0">
                <div class="box-header">
                    <div class="box-title">{{ __('Personal information') }}</div>
                </div>
                <div class="box-body">
                    <div class="{{ $fieldGrid }}">
                        @foreach($personalFields as $field)
                            @if(! array_key_exists('visible', $field) || $field['visible'])
                                <x-hrms.detail-field :label="$field['label']" :value="$field['value']" />
                            @endif
                        @endforeach
                        <x-hrms.detail-field :label="__('Residential / postal address')" col-span="2">{{ $employee->address ?: '—' }}</x-hrms.detail-field>
                        <x-hrms.detail-field :label="__('Permanent address')" col-span="2">{{ $employee->permanentAddress ?: '—' }}</x-hrms.detail-field>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box mt-0">
                <div class="box-header">
                    <div class="box-title">{{ __('Employment information') }}</div>
                </div>
                <div class="box-body">
                    <div class="{{ $fieldGrid }} mb-4">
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
                    </div>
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
                <div class="box mt-0">
                    <div class="box-header">
                        <div class="box-title">{{ __('Hierarchy') }}</div>
                    </div>
                    <div class="box-body">
                        <p class="hrms-hierarchy-path mb-0 break-words">{{ $placementPath }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-span-12">
            <div class="box mt-0">
                <div class="box-header">
                    <div class="box-title">{{ __('Service history') }}</div>
                </div>
                <div class="box-body">
                    <x-hrms.employee-record-history-tables :employee="$employee" />
                    @php
                        $historyEmpty = $employee->serviceRecords->isEmpty()
                            && $employee->disciplinaryActions->isEmpty()
                            && $employee->transfers->isEmpty()
                            && $employee->appointmentPeriods->isEmpty()
                            && $employee->deputations->isEmpty()
                            && $employee->houseRequisitions->isEmpty()
                            && $employee->medicalReimbursements->isEmpty()
                            && $employee->postings->isEmpty();
                    @endphp
                    @if($historyEmpty)
                        <p class="text-sm text-slate-500 mb-0">{{ __('No service records recorded yet.') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box mt-0">
                <div class="box-header">
                    <div class="box-title">{{ __('Education') }}</div>
                </div>
                <div class="box-body">
                    @php
                        $educationRows = $employee->relationLoaded('educations')
                            ? $employee->educations
                            : $employee->educations()->with('qualification')->get();
                        $recordCardClass = 'rounded-lg border border-slate-200 bg-white p-4 shadow-sm';
                    @endphp
                    @if($educationRows->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($educationRows as $education)
                                <div class="{{ $recordCardClass }}">
                                    <div class="{{ $fieldGrid }}">
                                        <x-hrms.detail-field :label="__('Highest Qualification')" :value="$education->qualification?->name" />
                                        <x-hrms.detail-field :label="__('Name of Degree')" :value="$education->degreeName" />
                                        <x-hrms.detail-field :label="__('Specialization')" :value="$education->specialization" />
                                        <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$education->technicalQualification" col-span="2" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="{{ $fieldGrid }}">
                            <x-hrms.detail-field :label="__('Highest Qualification')" :value="$employee->hrQualification?->name" />
                            <x-hrms.detail-field :label="__('Name of Degree')" :value="$employee->degreeName" />
                            <x-hrms.detail-field :label="__('Specialization')" :value="$employee->specialization" />
                            <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$employee->technicalQualification" col-span="2" />
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box mt-0">
                <div class="box-header">
                    <div class="box-title">{{ __('Documents') }}</div>
                </div>
                <div class="box-body">
                    @if($employee->documents->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($employee->documents as $doc)
                                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                                    <div class="{{ $fieldGrid }}">
                                        <x-hrms.detail-field :label="__('Document type')" :value="$doc->documentType" />
                                        <x-hrms.detail-field :label="__('File name')" :value="$doc->fileName" />
                                        <x-hrms.detail-field :label="__('Uploaded')" :value="$doc->createdAt?->format('d-m-Y')" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-500 mb-0">{{ __('No documents uploaded.') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-span-12">
            <div class="box mt-0">
                <div class="box-header">
                    <div class="box-title">{{ __('Trainings') }}</div>
                </div>
                <div class="box-body">
                    @if($employee->trainings->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($employee->trainings as $training)
                                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                                    <div class="{{ $fieldGrid }}">
                                        <x-hrms.detail-field :label="__('Title')" :value="$training->title" />
                                        <x-hrms.detail-field :label="__('Local / Foreign')" :value="$training->locationTypeLabel()" />
                                        <x-hrms.detail-field :label="__('Organized by')" :value="$training->organizedBy" />
                                        <x-hrms.detail-field :label="__('Country / City')" :value="$training->countryCity" />
                                        <x-hrms.detail-field :label="__('From')" :value="$training->dateFrom?->format('d-m-Y')" />
                                        <x-hrms.detail-field :label="__('To')" :value="$training->dateTo?->format('d-m-Y')" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-500 mb-0">{{ __('No trainings recorded.') }}</p>
                    @endif
                </div>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No documents uploaded.') }}</p>
            @endif
        </x-hrms.collapsible-section>

        {{-- 12. House Requisition --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="12"
            :title="__('House Requisition')"
            :count="$moduleCounts['house_requisition']"
            :count-label="$recordsLabel($moduleCounts['house_requisition'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="house_requisition"
                :always-show="true"
                :show-service-records="false"
            />
        </x-hrms.collapsible-section>

        {{-- 13. Medical Reimbursement --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="13"
            :title="__('Medical Reimbursement')"
            :count="$moduleCounts['medical_reimbursement']"
            :count-label="$recordsLabel($moduleCounts['medical_reimbursement'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="medical_reimbursement"
                :always-show="true"
                :show-service-records="false"
            />
        </x-hrms.collapsible-section>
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
            <div class="{{ $fieldGrid }}">
                @foreach($personalFields as $field)
                    @if(! array_key_exists('visible', $field) || $field['visible'])
                        <x-hrms.detail-field :label="$field['label']" :value="$field['value']" />
                    @endif
                @endforeach
                <x-hrms.detail-field :label="__('Residential / postal address')" col-span="2">{{ $employee->address ?: '—' }}</x-hrms.detail-field>
                <x-hrms.detail-field :label="__('Permanent address')" col-span="2">{{ $employee->permanentAddress ?: '—' }}</x-hrms.detail-field>
            </div>
        </div>

        {{-- Employment --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Employment information') }}</h3>
            <div class="{{ $fieldGrid }} mb-4">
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
            </div>
            @if(filled($placementPath))
                <div class="{{ $fieldGrid }} mb-4">
                    <x-hrms.detail-field :label="__('Organogram path')" col-span="2">{{ $placementPath }}</x-hrms.detail-field>
                </div>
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
            @php
                $historyEmptyUnified = $employee->serviceRecords->isEmpty()
                    && $employee->disciplinaryActions->isEmpty()
                    && $employee->transfers->isEmpty()
                    && $employee->appointmentPeriods->isEmpty()
                    && $employee->deputations->isEmpty()
                    && $employee->houseRequisitions->isEmpty()
                    && $employee->medicalReimbursements->isEmpty()
                    && $employee->postings->isEmpty();
            @endphp
            @if($historyEmptyUnified)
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
                <div class="space-y-3">
                    @foreach($educationRowsUnified as $education)
                        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Highest Qualification')" :value="$education->qualification?->name" />
                                <x-hrms.detail-field :label="__('Name of Degree')" :value="$education->degreeName" />
                                <x-hrms.detail-field :label="__('Specialization')" :value="$education->specialization" />
                                <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$education->technicalQualification" col-span="2" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="{{ $fieldGrid }}">
                    <x-hrms.detail-field :label="__('Highest Qualification')" :value="$employee->hrQualification?->name" />
                    <x-hrms.detail-field :label="__('Name of Degree')" :value="$employee->degreeName" />
                    <x-hrms.detail-field :label="__('Specialization')" :value="$employee->specialization" />
                    <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$employee->technicalQualification" />
                </div>
            @endif
        </div>

        {{-- Documents --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Documents') }}</h3>
            @if($employee->documents->isNotEmpty())
                <div class="space-y-3">
                    @foreach($employee->documents as $doc)
                        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Document type')" :value="$doc->documentType" />
                                <x-hrms.detail-field :label="__('File name')" :value="$doc->fileName" />
                                <x-hrms.detail-field :label="__('Uploaded')" :value="$doc->createdAt?->format('d-m-Y')" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No documents uploaded.') }}</p>
            @endif
        </div>

        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-t border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Trainings') }}</h3>
            @if($employee->trainings->isNotEmpty())
                <div class="space-y-3">
                    @foreach($employee->trainings as $training)
                        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Title')" :value="$training->title" />
                                <x-hrms.detail-field :label="__('Local / Foreign')" :value="$training->locationTypeLabel()" />
                                <x-hrms.detail-field :label="__('Organized by')" :value="$training->organizedBy" />
                                <x-hrms.detail-field :label="__('Country / City')" :value="$training->countryCity" />
                                <x-hrms.detail-field :label="__('From')" :value="$training->dateFrom?->format('d-m-Y')" />
                                <x-hrms.detail-field :label="__('To')" :value="$training->dateTo?->format('d-m-Y')" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No trainings recorded.') }}</p>
            @endif
        </div>
    </div>
@endif
