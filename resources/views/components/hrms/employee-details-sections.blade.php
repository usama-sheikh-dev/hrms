@props([
    'employee',
    'roleLabel' => 'N/A',
    'placementSteps' => [],
    'placementPath' => null,
    'wingLabel' => null,
    'upperHierarchyPath' => null,
    'upperHierarchySteps' => [],
    /**
     * record = Registration/Affiliation ir-* section cards (admin employee view);
     * cards = numbered accordion panels (profile);
     * unified = single card (compact ESS-style)
     */
    'layout' => 'unified',
    /** When set, used in the hero heading instead of full_name (e.g. admin view page). */
    'headingName' => null,
    /** When false, omit the in-component hero (page provides ir-header). */
    'showHero' => true,
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $emptyValue = __('N/A');
    $yesNoLabel = fn (?string $value): string => match ($value) {
        'yes' => __('Yes'),
        'no' => __('No'),
        default => $emptyValue,
    };
    $maritalStatusLabel = fn (?string $value): string => match ($value) {
        'married', 'yes' => __('Married'),
        'single', 'no' => __('Single'),
        default => $emptyValue,
    };
    $profileUrl = filled($employee->profilePhoto)
        ? asset('storage/'.$employee->profilePhoto)
        : null;
    $personalFields = [
        ['label' => __('Full Name'), 'value' => $employee->full_name ?: $employee->fullName],
        ['label' => __("Father's Name"), 'value' => $employee->fatherName],
        ['label' => __('Marital Status'), 'value' => $maritalStatusLabel($employee->maritalStatus)],
        ['label' => __('Spouse Name'), 'value' => $employee->spouseName, 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true)],
        ['label' => __('Whether Spouse Is In-Service?'), 'value' => $yesNoLabel($employee->spouseInService), 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true)],
        ['label' => __('Name of Department with City'), 'value' => $employee->spouseDepartment, 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true) && $employee->spouseInService === 'yes'],
        ['key' => 'email', 'label' => __('Personal Email Address'), 'value' => $employee->email],
        ['label' => __('Official Email Address (If any)'), 'value' => $employee->officialEmail],
        ['label' => __('Mobile Number'), 'value' => $employee->phone],
        ['label' => __('Office Phone Number (If any)'), 'value' => $employee->officePhone],
        ['label' => __('Emergency Contact Number'), 'value' => $employee->emergencyContactNumber],
        ['label' => __('Emergency Contact Name'), 'value' => $employee->emergencyContactName],
        ['label' => __('Relationship'), 'value' => $employee->emergencyContactRelationship],
        ['label' => __('Dual Nationality'), 'value' => $yesNoLabel($employee->dualNationality)],
        ['label' => __('Name of the Country'), 'value' => $employee->dualNationalityCountry, 'visible' => $employee->dualNationality === 'yes'],
        ['label' => __('CNIC Number'), 'value' => $employee->cnic],
        ['label' => __('Passport Number'), 'value' => $employee->passportNo],
        ['label' => __('Date of Birth'), 'value' => $employee->dateOfBirth?->format('d-m-Y') ?? $emptyValue],
        ['label' => __('Domicile Province'), 'value' => $employee->domicileProvince?->provinceName],
        ['label' => __('Domicile District'), 'value' => $employee->domicileDistrict?->districtName],
        ['label' => __('Place of Birth'), 'value' => $employee->placeOfBirth],
        ['label' => __('Gender'), 'value' => $employee->gender ? ucfirst($employee->gender) : $emptyValue],
        ['label' => __('Blood Group'), 'value' => $employee->bloodGroup],
        ['key' => 'profile_photo', 'label' => __('Profile Photo'), 'value' => $profileUrl],
        ['label' => __('Chronic Disease (If any)'), 'value' => $employee->chronicDisease],
        ['key' => 'address', 'label' => __('Residential/Postal Address'), 'value' => $employee->address, 'colSpan' => 2],
        ['key' => 'permanent_address', 'label' => __('Permanent Address'), 'value' => $employee->permanentAddress, 'colSpan' => 2],
        ['label' => __('Bank / Branch Name'), 'value' => $employee->bankBranchName],
        ['label' => __('Account Number (IBAN)'), 'value' => $employee->accountNumberIban],
        ['label' => __('Title of Account'), 'value' => $employee->accountTitle],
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
    ];
    $positionLabel = $employee->designation
        ? trim($employee->designation->name.(filled($employee->designation->payScaleLabel()) ? ' — '.$employee->designation->payScaleLabel() : ''))
        : $employee->position?->name;
    $isActive = $employee->isActive && $employee->status === 'active';
    $statusClasses = $isActive
        ? 'badge bg-success/10 text-success'
        : 'badge bg-secondary/10 text-secondary';
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $resolvedPlacementSteps = (is_array($placementSteps) && $placementSteps !== [])
        ? $placementSteps
        : \App\Support\HrmsEmployeeViewData::placementSteps($employee);
    $resolvedPlacementPath = filled($placementPath)
        ? (string) $placementPath
        : \App\Support\HrmsEmployeeViewData::placementPath($employee);
    if ($resolvedPlacementPath === '' && $resolvedPlacementSteps !== []) {
        $resolvedPlacementPath = collect($resolvedPlacementSteps)->pluck('name')->filter()->implode(' › ');
    }
    $resolvedWingLabel = filled($wingLabel)
        ? (string) $wingLabel
        : \App\Support\HrmsEmployeeViewData::wingLabel($employee);
    $resolvedUpperHierarchySteps = (is_array($upperHierarchySteps) && $upperHierarchySteps !== [])
        ? $upperHierarchySteps
        : \App\Support\HrmsEmployeeViewData::upperHierarchySteps($employee);
    $resolvedUpperHierarchyPath = filled($upperHierarchyPath)
        ? (string) $upperHierarchyPath
        : (\App\Support\HrmsEmployeeViewData::upperHierarchyPath($employee)
            ?: collect($resolvedUpperHierarchySteps)->pluck('name')->filter()->implode(' › '));
    $placementPath = $resolvedPlacementPath;
    $wingLabel = $resolvedWingLabel;
    $fieldGrid = 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3';
    $fieldGridBasic = 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3';
    $heroName = filled($headingName) ? $headingName : ($employee->full_name ?: $emptyValue);
    $employeeTypeTerms = \App\Support\HrmsEmployeeTypeTerms::resolveForEmployee($employee);
    $employeeTypeDuration = $employeeTypeTerms['duration'] ?? $employee->duration;
    $employeeTypeEndDate = filled($employeeTypeTerms['dateOfRetirement'] ?? null)
        ? \Carbon\Carbon::parse($employeeTypeTerms['dateOfRetirement'])->format('M j, Y')
        : ($employee->dateOfRetirement?->format('M j, Y') ?? $emptyValue);
    $serviceRetirementYmd = \App\Support\HrmsEmployeeTypeTerms::serviceRetirementDate($employee->dateOfBirth);
    $serviceRetirementDisplay = $serviceRetirementYmd
        ? \Carbon\Carbon::parse($serviceRetirementYmd)->format('d-m-Y')
        : ($employee->dateOfRetirement?->format('d-m-Y') ?? $employeeTypeEndDate);
    $employmentEnd = \App\Support\HrmsEmployeeEmploymentEnd::summarize($employee);
    $employmentEndsIn = $employmentEnd['label'];
    $employmentEndsBadgeClasses = $employmentEnd['badgeClasses'];
    $employmentTypeCode = $employee->employeeType?->code;
    $isRegularEmployment = $employmentTypeCode === \App\Support\HrmsEmployeeTypeCatalog::CODE_REGULAR
        || $employmentTypeCode === 'promotion';
    $isDeputationEmployment = $employmentTypeCode === \App\Support\HrmsEmployeeTypeCatalog::CODE_DEPUTATION;
    $isContractEmployment = \App\Support\HrmsEmployeeTypeCatalog::isContractCode($employmentTypeCode);
    $usesProjectEmployment = \App\Support\HrmsEmployeeTypeCatalog::usesProjectDesignations($employmentTypeCode);
    $isResourceEmployment = $employmentTypeCode === \App\Support\HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON;
    $isShortTermEmployment = $employmentTypeCode === \App\Support\HrmsEmployeeTypeCatalog::CODE_SHORT_TERM;
    // Project is Contract (PSDP) and Short Term; still show if a legacy projectId remains.
    $showProjectOnEmployment = $usesProjectEmployment || filled($employee->projectId);
    $designationEmploymentLabel = $isDeputationEmployment
        ? __('Deputation against the post of')
        : __('Designation');
    $payScaleEmploymentLabel = $isDeputationEmployment
        ? __('Pay Scale in NAVTTC')
        : ($isContractEmployment ? __('Pay scale') : __('BPS / Pay scale'));

    $latestDeputation = $employee->relationLoaded('deputations')
        ? $employee->deputations->sortByDesc('id')->first()
        : null;
    $deputationAgainstLabel = $latestDeputation?->deputationAgainstDesignation
        ? trim($latestDeputation->deputationAgainstDesignation->name.(
            filled($latestDeputation->payScaleInNavttc) ? ' — '.$latestDeputation->payScaleInNavttc : ''
        ))
        : $positionLabel;
    $payScaleNavttc = $employee->resolvedPayScaleGrade()
        ?: ($employee->payScaleGrade ?: ($latestDeputation?->payScaleInNavttc));

    $employmentFields = [
        ['label' => __('Type of Employment'), 'value' => $employee->employeeType?->name],
    ];

    if ($isDeputationEmployment) {
        $employmentFields = array_merge($employmentFields, [
            ['label' => $designationEmploymentLabel, 'value' => $deputationAgainstLabel],
            [
                'label' => __('Date of joining in NAVTTC'),
                'value' => ($employee->joiningDate ?? $latestDeputation?->dateOfJoiningInNavttc)?->format('d-m-Y') ?? $emptyValue,
            ],
            ['label' => $payScaleEmploymentLabel, 'value' => $payScaleNavttc],
            [
                'label' => __('Date of Superannuation / Retirement'),
                'value' => $serviceRetirementDisplay,
            ],
            [
                'label' => __('Date of Completion of deputation period'),
                'value' => ($employee->deputationCompletionDate ?? $latestDeputation?->dateOfCompletionOfDeputation)?->format('d-m-Y') ?? $emptyValue,
            ],
            [
                'label' => __('Employment Ends In'),
                'value' => $employmentEndsIn,
                'badgeClasses' => $employmentEndsBadgeClasses,
            ],
        ]);
    } elseif ($isRegularEmployment) {
        $employmentFields = array_merge($employmentFields, [
            ['label' => $designationEmploymentLabel, 'value' => $positionLabel],
            [
                'label' => __('Date of Entry into Government Service'),
                'value' => $employee->governmentServiceEntryDate?->format('d-m-Y'),
            ],
            [
                'label' => __('Date of joining in NAVTTC'),
                'value' => $employee->joiningDate?->format('d-m-Y') ?? $emptyValue,
            ],
            [
                'label' => $payScaleEmploymentLabel,
                'value' => $employee->resolvedPayScaleGrade() ?: $employee->payScaleGrade,
            ],
            [
                'label' => __('Quota'),
                'value' => $employee->quota?->name,
            ],
            [
                'label' => __('Date of Superannuation / Retirement'),
                'value' => $serviceRetirementDisplay,
            ],
            [
                'label' => __('Previous Department'),
                'value' => $employee->previousDepartmentName,
            ],
            [
                'label' => __('Designation in previous department with BPS'),
                'value' => $employee->previousDesignationWithBps,
            ],
            [
                'label' => __('Employment Ends In'),
                'value' => $employmentEndsIn,
                'badgeClasses' => $employmentEndsBadgeClasses,
            ],
        ]);
    } elseif ($isContractEmployment) {
        $employmentFields = array_merge($employmentFields, [
            [
                'label' => __('Project Name'),
                'value' => $employee->project?->name,
                'visible' => $usesProjectEmployment || filled($employee->projectId),
            ],
            ['label' => $designationEmploymentLabel, 'value' => $positionLabel],
            [
                'label' => __('Date of joining in NAVTTC'),
                'value' => $employee->joiningDate?->format('d-m-Y') ?? $emptyValue,
            ],
            [
                'label' => $payScaleEmploymentLabel,
                'value' => $employee->resolvedPayScaleGrade() ?: $employee->payScaleGrade,
            ],
            [
                'label' => __('Date of initial Contract Expiry'),
                'value' => $employee->dateOfRetirement?->format('d-m-Y') ?? $employeeTypeEndDate,
            ],
            [
                'label' => __('Employment Ends In'),
                'value' => $employmentEndsIn,
                'badgeClasses' => $employmentEndsBadgeClasses,
            ],
            [
                'label' => __('Duration (remaining)'),
                'value' => $employeeTypeDuration,
            ],
        ]);
    } elseif ($isShortTermEmployment) {
        $employmentFields = array_merge($employmentFields, [
            [
                'label' => __('Project Name'),
                'value' => $employee->project?->name,
                'visible' => true,
            ],
            [
                'label' => $designationEmploymentLabel,
                'value' => $positionLabel,
            ],
            [
                'label' => __('Date of joining in NAVTTC'),
                'value' => $employee->joiningDate?->format('d-m-Y') ?? $emptyValue,
            ],
            [
                'label' => __('Duration (days)'),
                'value' => $employeeTypeDuration,
            ],
            [
                'label' => __('Date of Expiry'),
                'value' => $employee->dateOfRetirement?->format('d-m-Y') ?? $employeeTypeEndDate,
            ],
            [
                'label' => __('Employment Ends In'),
                'value' => $employmentEndsIn,
                'badgeClasses' => $employmentEndsBadgeClasses,
            ],
        ]);
    } elseif ($isResourceEmployment) {
        $employmentFields = array_merge($employmentFields, [
            [
                'label' => $designationEmploymentLabel,
                'value' => $positionLabel,
                'visible' => filled($positionLabel),
            ],
            [
                'label' => __('Date of joining in NAVTTC'),
                'value' => $employee->joiningDate?->format('d-m-Y') ?? $emptyValue,
            ],
            [
                'label' => __('Duration (days)'),
                'value' => $employeeTypeDuration,
            ],
            [
                'label' => __('Date of Expiry'),
                'value' => $employee->dateOfRetirement?->format('d-m-Y') ?? $employeeTypeEndDate,
            ],
            [
                'label' => __('Employment Ends In'),
                'value' => $employmentEndsIn,
                'badgeClasses' => $employmentEndsBadgeClasses,
            ],
        ]);
    } else {
        $employmentFields = array_merge($employmentFields, [
            [
                'label' => __('Project Name'),
                'value' => $employee->project?->name,
                'visible' => $showProjectOnEmployment,
            ],
            ['label' => $designationEmploymentLabel, 'value' => $positionLabel],
            [
                'label' => __('Date of joining in NAVTTC'),
                'value' => $employee->joiningDate?->format('d-m-Y') ?? $emptyValue,
            ],
            [
                'label' => $payScaleEmploymentLabel,
                'value' => $employee->resolvedPayScaleGrade() ?: $employee->payScaleGrade,
                'visible' => ! $isResourceEmployment,
            ],
            [
                'label' => __('Employment Ends In'),
                'value' => $employmentEndsIn,
                'badgeClasses' => $employmentEndsBadgeClasses,
            ],
            [
                'label' => __('Duration (remaining)'),
                'value' => $employeeTypeDuration,
            ],
            [
                'label' => __('End date'),
                'value' => $employeeTypeEndDate,
            ],
        ]);
    }

    $employmentFields[] = [
        'label' => __('Wing / Department'),
        'value' => $wingLabel,
    ];
    $employmentFields[] = [
        'label' => __('Upper Hierarchy'),
        'value' => filled($resolvedUpperHierarchyPath) ? $resolvedUpperHierarchyPath : null,
        'colSpan' => 2,
    ];

    if ($layout !== 'record' && (filled($placementPath) || $resolvedPlacementSteps !== [])) {
        $employmentFields[] = [
            'label' => __('Organizational placement'),
            'value' => filled($placementPath) ? $placementPath : null,
            'colSpan' => 2,
        ];
        foreach ($resolvedPlacementSteps as $step) {
            $stepLevel = $step['level'] ?? null;
            if ($stepLevel === \App\Support\HrmsOrganogram::LEVEL_WING && filled($wingLabel)) {
                continue;
            }
            $employmentFields[] = [
                'label' => $step['label'] ?? __('Unit'),
                'value' => $step['name'] ?? null,
            ];
        }
    }

    $officeTypeLabel = null;
    $currentPostingForScope = $employee->relationLoaded('currentPosting')
        ? $employee->currentPosting
        : null;
    if (! $currentPostingForScope) {
        $employee->loadMissing('currentPosting');
        $currentPostingForScope = $employee->currentPosting;
    }
    if (! $currentPostingForScope && $employee->relationLoaded('postings')) {
        $currentPostingForScope = $employee->postings->firstWhere('isCurrent', true);
    }
    if (filled($currentPostingForScope?->officeScope)) {
        $officeTypeLabel = \App\Support\HrmsOfficeScope::label($currentPostingForScope->officeScope);
    }

    $hierarchyFields = [
        [
            'label' => __('NAVTTC Role / Designation in NAVTTC'),
            'value' => ($roleLabel !== '' && $roleLabel !== $emptyValue) ? $roleLabel : null,
        ],
        [
            'label' => __('Office Type / Place of Posting'),
            'value' => $officeTypeLabel,
            'visible' => filled($officeTypeLabel),
        ],
        [
            'label' => __('Wing / Department'),
            'value' => $wingLabel,
        ],
        [
            'label' => __('Upper Hierarchy'),
            'value' => filled($resolvedUpperHierarchyPath) ? $resolvedUpperHierarchyPath : null,
            'colSpan' => 2,
        ],
        [
            'label' => __('Organizational placement'),
            'value' => filled($placementPath) ? $placementPath : null,
            'colSpan' => 2,
        ],
    ];

    // Full chain as labeled rows (Head, Wing, Director, DD, AD, …).
    foreach ($resolvedPlacementSteps as $step) {
        $hierarchyFields[] = [
            'label' => $step['label'] ?? __('Unit'),
            'value' => $step['name'] ?? null,
        ];
    }
@endphp

@php
    $educationRows = $employee->relationLoaded('educations')
        ? $employee->educations
        : collect();
    $recordCardClass = 'rounded-lg border border-slate-200/80 bg-slate-50/50 p-3';
    $countOrRelation = static function (string $relation, string $countAttribute) use ($employee): int {
        if ($employee->relationLoaded($relation)) {
            return $employee->{$relation}->count();
        }

        $count = $employee->getAttribute($countAttribute);

        return is_numeric($count) ? (int) $count : 0;
    };
    $moduleCounts = [
        'posting' => $countOrRelation('postings', 'postings_count'),
        'service_records' => $countOrRelation('serviceRecords', 'service_records_count'),
        'family_tree' => $countOrRelation('familyMembers', 'family_members_count'),
        'extension' => $employee->relationLoaded('appointmentPeriods')
            ? $employee->appointmentPeriods->filter(fn ($row) => $row->isExtensionRecord())->count()
            : (int) ($employee->extension_appointment_periods_count ?? 0),
        'transfer' => $countOrRelation('transfers', 'transfers_count'),
        'death_case' => $countOrRelation('deathCases', 'death_cases_count'),
        'disciplinary' => $countOrRelation('disciplinaryActions', 'disciplinary_actions_count'),
        'deputation' => $countOrRelation('deputations', 'deputations_count'),
        'education' => max(
            $employee->relationLoaded('educations')
                ? $educationRows->count()
                : (int) ($employee->educations_count ?? 0),
            filled($employee->qualificationId) || filled($employee->degreeName) || filled($employee->specialization) || filled($employee->technicalQualification) ? 1 : 0
        ),
        'training' => $countOrRelation('trainings', 'trainings_count'),
        'documents' => $countOrRelation('documents', 'documents_count'),
        'house_requisition' => $countOrRelation('houseRequisitions', 'house_requisitions_count'),
        'medical_reimbursement' => $countOrRelation('medicalReimbursements', 'medical_reimbursements_count'),
    ];
    $personalFieldCount = collect($personalFields)
        ->filter(fn (array $field): bool => ! array_key_exists('visible', $field) || $field['visible'])
        ->count();
    $employmentFieldCount = collect($employmentFields)
        ->filter(fn (array $field): bool => ! array_key_exists('visible', $field) || $field['visible'])
        ->count();
    $recordsLabel = fn (int $count): string => $count === 1
        ? __('1 record')
        : __(':count records', ['count' => $count]);
    $fieldVariant = $layout === 'record' ? 'ir' : 'hrms';
    $detailFieldGrid = $layout === 'record' ? 'ir-field-grid' : $fieldGrid;

    $adFieldIsMissing = static function (mixed $value) use ($emptyValue): bool {
        if ($value === null || $value === false) {
            return true;
        }
        $text = trim((string) $value);

        return $text === ''
            || in_array($text, ['Not Provided', 'N/A', '—', '-', $emptyValue, __('Not Provided'), __('N/A')], true);
    };
    $adFieldStats = static function (array $fields, $employee = null) use ($adFieldIsMissing): array {
        $visible = collect($fields)
            ->filter(fn (array $field): bool => ! array_key_exists('visible', $field) || $field['visible'])
            ->values();
        $provided = 0;
        foreach ($visible as $field) {
            $key = $field['key'] ?? null;
            if ($key === 'profile_photo') {
                if (filled($employee?->profilePhoto)) {
                    $provided++;
                }
                continue;
            }
            if (! $adFieldIsMissing($field['value'] ?? null)) {
                $provided++;
            }
        }

        return ['provided' => $provided, 'total' => $visible->count()];
    };
    $personalStats = $adFieldStats($personalFields, $employee);
    $employmentStats = $adFieldStats($employmentFields, $employee);
    $hierarchyStats = $adFieldStats($hierarchyFields, $employee);

    $lazyViewSections = $layout === 'record'
        && isset($this)
        && is_object($this)
        && method_exists($this, 'ensureViewSectionReady');
    $readyViewSectionsMap = ($lazyViewSections && property_exists($this, 'readyViewSections') && is_array($this->readyViewSections))
        ? $this->readyViewSections
        : [];
    $viewSectionReady = static function (string $key) use ($lazyViewSections, $readyViewSectionsMap): bool {
        if (! $lazyViewSections) {
            return true;
        }

        return (bool) ($readyViewSectionsMap[$key] ?? false);
    };
@endphp

@if($layout === 'record')
    <div class="hrms-employee-view-sections">
        <div class="ad-steps-head">
            <div>
                <h2>{{ __('Employee Profile') }}</h2>
                <p>{{ __('Expand any section to review submitted information and documents.') }}</p>
            </div>
            <div class="ad-legend">
                <span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="rgb(var(--success))" stroke-width="2"/>
                        <path d="M8 12.5l2.5 2.5L16 9" stroke="rgb(var(--success))" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    {{ __('Provided') }}
                </span>
                <span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="rgb(var(--text-muted))" stroke-width="2" stroke-dasharray="3 3"/>
                    </svg>
                    {{ __('Not provided') }}
                </span>
            </div>
        </div>

        <div class="ad-accordion">
            <x-hrms.ad-accordion-step
                step-key="personal"
                icon="ri-user-line"
                :title="__('Personal information')"
                mode="fields"
                :provided="$personalStats['provided']"
                :total="$personalStats['total']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('personal')"
            >
                @if($viewSectionReady('personal'))
                    <x-hrms.ad-detail-fields
                        :fields="$personalFields"
                        :employee="$employee"
                        :group-label="__('Details')"
                        :empty-value="__('Not Provided')"
                    />
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="family_tree"
                icon="ri-group-line"
                :title="__('Family Tree')"
                mode="records"
                :provided="$moduleCounts['family_tree']"
                :total="$moduleCounts['family_tree']"
                :record-count="$moduleCounts['family_tree']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('family_tree')"
            >
                @if($viewSectionReady('family_tree'))
                    @if($moduleCounts['family_tree'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['family_tree'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="family_tree"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="employment"
                icon="ri-briefcase-4-line"
                :title="__('Employment Details')"
                mode="fields"
                :provided="$employmentStats['provided']"
                :total="$employmentStats['total']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('employment')"
            >
                @if($viewSectionReady('employment'))
                    <x-hrms.ad-detail-fields
                        :fields="$employmentFields"
                        :employee="$employee"
                        :group-label="__('Details')"
                        :empty-value="__('Not Provided')"
                    />
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="hierarchy"
                icon="ri-node-tree"
                :title="__('Organizational hierarchy')"
                mode="fields"
                :provided="$hierarchyStats['provided']"
                :total="$hierarchyStats['total']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('hierarchy')"
            >
                @if($viewSectionReady('hierarchy'))
                    <x-hrms.ad-detail-fields
                        :fields="$hierarchyFields"
                        :employee="$employee"
                        :group-label="__('Details')"
                        :empty-value="__('Not Provided')"
                    />
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="posting"
                icon="ri-building-line"
                :title="__('Posting Details')"
                mode="records"
                :provided="$moduleCounts['posting']"
                :total="$moduleCounts['posting']"
                :record-count="$moduleCounts['posting']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('posting')"
            >
                @if($viewSectionReady('posting'))
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <span class="ad-group-tab">
                            <span>{{ __('Records') }}</span>
                            <span class="n">{{ $moduleCounts['posting'] }}</span>
                        </span>
                    </div>
                    <x-hrms.employee-posting-records
                        :employee="$employee"
                        :role-label="$roleLabel"
                        :position-label="$positionLabel"
                        :placement-path="$placementPath"
                        :placement-steps="$resolvedPlacementSteps"
                        :wing-label="$wingLabel"
                        :upper-hierarchy-path="$resolvedUpperHierarchyPath"
                        :field-grid="$fieldGrid"
                    />
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="service_records"
                icon="ri-file-list-3-line"
                :title="__('Service Records')"
                mode="records"
                :provided="$moduleCounts['service_records']"
                :total="$moduleCounts['service_records']"
                :record-count="$moduleCounts['service_records']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('service_records')"
            >
                @if($viewSectionReady('service_records'))
                    @if($moduleCounts['service_records'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['service_records'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="service_records"
                            :always-show="true"
                            :show-hr-actions="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="extension"
                icon="ri-calendar-schedule-line"
                :title="__('Extension')"
                mode="records"
                :provided="$moduleCounts['extension']"
                :total="$moduleCounts['extension']"
                :record-count="$moduleCounts['extension']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('extension')"
            >
                @if($viewSectionReady('extension'))
                    @if($moduleCounts['extension'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['extension'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="extension"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="transfer"
                icon="ri-arrow-left-right-line"
                :title="__('Transfer')"
                mode="records"
                :provided="$moduleCounts['transfer']"
                :total="$moduleCounts['transfer']"
                :record-count="$moduleCounts['transfer']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('transfer')"
            >
                @if($viewSectionReady('transfer'))
                    @if($moduleCounts['transfer'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['transfer'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="transfer"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="death_case"
                icon="ri-heart-pulse-line"
                :title="__('Death Case')"
                mode="records"
                :provided="$moduleCounts['death_case']"
                :total="$moduleCounts['death_case']"
                :record-count="$moduleCounts['death_case']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('death_case')"
            >
                @if($viewSectionReady('death_case'))
                    @if($moduleCounts['death_case'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['death_case'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="death_case"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="disciplinary"
                icon="ri-error-warning-line"
                :title="__('Disciplinary Proceedings')"
                mode="records"
                :provided="$moduleCounts['disciplinary']"
                :total="$moduleCounts['disciplinary']"
                :record-count="$moduleCounts['disciplinary']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('disciplinary')"
            >
                @if($viewSectionReady('disciplinary'))
                    @if($moduleCounts['disciplinary'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['disciplinary'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="disciplinary"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="deputation"
                icon="ri-exchange-line"
                :title="__('Deputation')"
                mode="records"
                :provided="$moduleCounts['deputation']"
                :total="$moduleCounts['deputation']"
                :record-count="$moduleCounts['deputation']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('deputation')"
            >
                @if($viewSectionReady('deputation'))
                    @if($moduleCounts['deputation'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['deputation'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="deputation"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="education"
                icon="ri-book-open-line"
                :title="__('Education')"
                mode="records"
                :provided="$moduleCounts['education']"
                :total="$moduleCounts['education']"
                :record-count="$moduleCounts['education']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('education')"
            >
                @if($viewSectionReady('education'))
                    @if($moduleCounts['education'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['education'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-education-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="training"
                icon="ri-graduation-cap-line"
                :title="__('Training')"
                mode="records"
                :provided="$moduleCounts['training']"
                :total="$moduleCounts['training']"
                :record-count="$moduleCounts['training']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('training')"
            >
                @if($viewSectionReady('training'))
                    @if($moduleCounts['training'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['training'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-training-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="documents"
                icon="ri-folder-user-line"
                :title="__('Documents')"
                mode="records"
                :provided="$moduleCounts['documents']"
                :total="$moduleCounts['documents']"
                :record-count="$moduleCounts['documents']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('documents')"
            >
                @if($viewSectionReady('documents'))
                    @if($moduleCounts['documents'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['documents'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-document-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="house_requisition"
                icon="ri-home-4-line"
                :title="__('House Requisition')"
                mode="records"
                :provided="$moduleCounts['house_requisition']"
                :total="$moduleCounts['house_requisition']"
                :record-count="$moduleCounts['house_requisition']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('house_requisition')"
            >
                @if($viewSectionReady('house_requisition'))
                    @if($moduleCounts['house_requisition'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['house_requisition'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="house_requisition"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>

            <x-hrms.ad-accordion-step
                step-key="medical_reimbursement"
                icon="ri-hospital-line"
                :title="__('Medical Reimbursement')"
                mode="records"
                :provided="$moduleCounts['medical_reimbursement']"
                :total="$moduleCounts['medical_reimbursement']"
                :record-count="$moduleCounts['medical_reimbursement']"
                :lazy-method="$lazyViewSections ? 'ensureViewSectionReady' : null"
                :ready="$viewSectionReady('medical_reimbursement')"
            >
                @if($viewSectionReady('medical_reimbursement'))
                    @if($moduleCounts['medical_reimbursement'] === 0)
                        <div class="ad-empty-state">
                            <i class="ri-inbox-line ad-empty-icon"></i>
                            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <span class="ad-group-tab">
                                <span>{{ __('Records') }}</span>
                                <span class="n">{{ $moduleCounts['medical_reimbursement'] }}</span>
                            </span>
                        </div>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="medical_reimbursement"
                            :always-show="true"
                            :show-service-records="false"
                        />
                    @endif
                @endif
            </x-hrms.ad-accordion-step>
        </div>
    </div>
@elseif($layout === 'cards')
    <div class="grid grid-cols-12 gap-2 hrms-employee-view-sections hrms-employee-panels">
        @if($showHero)
            {{-- Summary strip --}}
            <div class="col-span-12">
                <div class="hrms-emp-hero">
                    <div class="hrms-emp-hero__main">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <h2 class="hrms-employee-view-summary__name mb-0">{{ $heroName }}</h2>
                            <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                        </div>
                        @if(filled($employee->employeeCode))
                            <p class="hrms-employee-view-summary__code mb-0"><code>{{ $employee->employeeCode }}</code></p>
                        @endif
                    </div>
                    <dl class="hrms-emp-hero__meta">
                        <div>
                            <dt>{{ __('Designation') }}</dt>
                            <dd>{{ $positionLabel ?: $emptyValue }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Employee type') }}</dt>
                            <dd>{{ $employee->employeeType?->name ?: $emptyValue }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        @endif

        {{-- 1. Personal information --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="1"
            :title="__('Personal information')"
            :count="$personalFieldCount"
            :count-label="__(':count field(s)', ['count' => $personalFieldCount])"
            :open="false"
        >
                <dl class="{{ $fieldGrid }}">
                    @foreach($personalFields as $field)
                        @if(! array_key_exists('visible', $field) || $field['visible'])
                        @php $fieldKey = $field['key'] ?? null; @endphp
                        @if($fieldKey === 'profile_photo')
                            <x-hrms.detail-field :label="$field['label']">
                                @if(filled($employee->profilePhoto))
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-0.5"
                                        title="{{ __('View photo') }}"
                                        aria-label="{{ __('View photo') }}"
                                        onclick="window.openMediaPreview && window.openMediaPreview(@js(__('Profile photo')), @js((string) $employee->profilePhoto))"
                                    >
                                        <i class="ri-eye-line me-1"></i>{{ __('View') }}
                                    </button>
                                @else
                                    {{ $emptyValue }}
                                @endif
                            </x-hrms.detail-field>
                        @elseif($fieldKey === 'email')
                            <x-hrms.detail-field :label="$field['label']">
                                @if(filled($employee->email))
                                    <a href="mailto:{{ $employee->email }}" class="text-primary hover:underline break-all">{{ $employee->email }}</a>
                                @else
                                    {{ $emptyValue }}
                                @endif
                            </x-hrms.detail-field>
                        @else
                            <x-hrms.detail-field
                                :label="$field['label']"
                                :value="$field['value']"
                                :col-span="$field['colSpan'] ?? null"
                            />
                        @endif
                        @endif
                    @endforeach
                </dl>

            <div class="mt-5 pt-4 border-t border-slate-100">
                <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Family Tree') }}</h4>
                <x-hrms.employee-record-history-tables
                    :employee="$employee"
                    section="family_tree"
                    :always-show="true"
                    :show-service-records="false"
                />
        </div>
        </x-hrms.collapsible-section>

        {{-- 2. Employment Details --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="2"
            :title="__('Employment Details')"
            :count="$employmentFieldCount"
            :count-label="__(':count field(s)', ['count' => $employmentFieldCount])"
            :open="false"
        >
            <dl class="{{ $fieldGrid }}">
                @foreach($employmentFields as $field)
                    @if(! array_key_exists('visible', $field) || $field['visible'])
                        <x-hrms.detail-field :label="$field['label']" :col-span="$field['colSpan'] ?? null">
                            @if(filled($field['badgeClasses'] ?? null) && filled($field['value'] ?? null))
                                <span class="{{ $field['badgeClasses'] }}">{{ $field['value'] }}</span>
                            @else
                                {{ filled($field['value'] ?? null) ? $field['value'] : $emptyValue }}
                            @endif
                    </x-hrms.detail-field>
                @endif
                        @endforeach
                </dl>
        </x-hrms.collapsible-section>

        {{-- 3. Posting Details --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="3"
            :title="__('Posting Details')"
            :count="$moduleCounts['posting']"
            :count-label="$recordsLabel($moduleCounts['posting'])"
        >
            <x-hrms.employee-posting-records
                :employee="$employee"
                :role-label="$roleLabel"
                :position-label="$positionLabel"
                :placement-path="$placementPath"
                :placement-steps="$resolvedPlacementSteps"
                :wing-label="$wingLabel"
                :upper-hierarchy-path="$resolvedUpperHierarchyPath"
                :field-grid="$fieldGrid"
            />
        </x-hrms.collapsible-section>

        {{-- 4. Service Records --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="4"
            :title="__('Service Records')"
            :count="$moduleCounts['service_records']"
            :count-label="$recordsLabel($moduleCounts['service_records'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="service_records"
                :always-show="true"
                :show-hr-actions="false"
            />
        </x-hrms.collapsible-section>

        {{-- 5. Extension --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="5"
            :title="__('Extension')"
            :count="$moduleCounts['extension']"
            :count-label="$recordsLabel($moduleCounts['extension'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="extension"
                :always-show="true"
                :show-service-records="false"
            />
        </x-hrms.collapsible-section>

        {{-- 6. Transfer --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="6"
            :title="__('Transfer')"
            :count="$moduleCounts['transfer']"
            :count-label="$recordsLabel($moduleCounts['transfer'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="transfer"
                :always-show="true"
                :show-service-records="false"
            />
        </x-hrms.collapsible-section>

        {{-- 7. Death Case --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="7"
            :title="__('Death Case')"
            :count="$moduleCounts['death_case']"
            :count-label="$recordsLabel($moduleCounts['death_case'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="death_case"
                :always-show="true"
                :show-service-records="false"
            />
        </x-hrms.collapsible-section>

        {{-- 8. Disciplinary Proceedings --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="8"
            :title="__('Disciplinary Proceedings')"
            :count="$moduleCounts['disciplinary']"
            :count-label="$recordsLabel($moduleCounts['disciplinary'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="disciplinary"
                :always-show="true"
                :show-service-records="false"
            />
        </x-hrms.collapsible-section>

        {{-- 9. Deputation --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="9"
            :title="__('Deputation')"
            :count="$moduleCounts['deputation']"
            :count-label="$recordsLabel($moduleCounts['deputation'])"
        >
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="deputation"
                :always-show="true"
                :show-service-records="false"
            />
        </x-hrms.collapsible-section>

        {{-- 10. Education --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="10"
            :title="__('Education')"
            :count="$moduleCounts['education']"
            :count-label="$recordsLabel($moduleCounts['education'])"
        >
            <x-hrms.employee-education-records
                :employee="$employee"
                :field-grid="$fieldGrid"
                :card-class="$recordCardClass"
            />
        </x-hrms.collapsible-section>

        {{-- 11. Training --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="11"
            :title="__('Training')"
            :count="$moduleCounts['training']"
            :count-label="$recordsLabel($moduleCounts['training'])"
        >
            <x-hrms.employee-training-records
                :employee="$employee"
                :field-grid="$fieldGrid"
                :card-class="$recordCardClass"
            />
        </x-hrms.collapsible-section>

        {{-- 12. Documents --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="12"
            :title="__('Documents')"
            :count="$moduleCounts['documents']"
            :count-label="$recordsLabel($moduleCounts['documents'])"
        >
            <x-hrms.employee-document-records
                :employee="$employee"
                :field-grid="$fieldGrid"
                :card-class="$recordCardClass"
            />
        </x-hrms.collapsible-section>

        {{-- 13. House Requisition --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="13"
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

        {{-- 14. Medical Reimbursement --}}
        <x-hrms.collapsible-section
            variant="numbered"
            :index="14"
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
            <dl class="{{ $fieldGrid }}">
                @foreach($personalFields as $field)
                    @if(! array_key_exists('visible', $field) || $field['visible'])
                        @php $fieldKey = $field['key'] ?? null; @endphp
                        @if($fieldKey === 'profile_photo')
                            <x-hrms.detail-field :label="$field['label']">
                                @if(filled($employee->profilePhoto))
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-0.5"
                                        title="{{ __('View photo') }}"
                                        aria-label="{{ __('View photo') }}"
                                        onclick="window.openMediaPreview && window.openMediaPreview(@js(__('Profile photo')), @js((string) $employee->profilePhoto))"
                                    >
                                        <i class="ri-eye-line me-1"></i>{{ __('View') }}
                                    </button>
                                @else
                                    {{ $emptyValue }}
                                @endif
                            </x-hrms.detail-field>
                        @elseif($fieldKey === 'email')
                            <x-hrms.detail-field :label="$field['label']">
                                @if(filled($employee->email))
                                    <a href="mailto:{{ $employee->email }}" class="text-primary hover:underline break-all">{{ $employee->email }}</a>
                                @else
                                    {{ $emptyValue }}
                                @endif
                            </x-hrms.detail-field>
                        @else
                            <x-hrms.detail-field
                                :label="$field['label']"
                                :value="$field['value']"
                                :col-span="$field['colSpan'] ?? null"
                            />
                        @endif
                    @endif
                @endforeach
            </dl>
        </div>

        {{-- Family Tree --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Family Tree') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="family_tree"
                :always-show="true"
                :show-service-records="false"
            />
        </div>

        {{-- Employment Details --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Employment Details') }}</h3>
            <dl class="{{ $fieldGrid }}">
                @foreach($employmentFields as $field)
                    @if(! array_key_exists('visible', $field) || $field['visible'])
                        <x-hrms.detail-field :label="$field['label']" :col-span="$field['colSpan'] ?? null">
                            @if(filled($field['badgeClasses'] ?? null) && filled($field['value'] ?? null))
                                <span class="{{ $field['badgeClasses'] }}">{{ $field['value'] }}</span>
                            @else
                                {{ filled($field['value'] ?? null) ? $field['value'] : $emptyValue }}
                            @endif
                </x-hrms.detail-field>
                    @endif
                @endforeach
            </dl>
        </div>

        {{-- Posting Details --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Posting Details') }}</h3>
            <x-hrms.employee-posting-records
                :employee="$employee"
                :role-label="$roleLabel"
                :position-label="$positionLabel"
                :placement-path="$placementPath"
                :placement-steps="$resolvedPlacementSteps"
                :wing-label="$wingLabel"
                :upper-hierarchy-path="$resolvedUpperHierarchyPath"
                :field-grid="$fieldGrid"
            />
        </div>

        {{-- Service Records --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Service Records') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="service_records"
                :always-show="true"
                :show-hr-actions="false"
            />
        </div>

        {{-- Extension --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Extension') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="extension"
                :always-show="true"
                :show-service-records="false"
            />
        </div>

        {{-- Transfer --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Transfer') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="transfer"
                :always-show="true"
                :show-service-records="false"
            />
        </div>

        {{-- Death Case --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Death Case') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="death_case"
                :always-show="true"
                :show-service-records="false"
            />
        </div>

        {{-- Disciplinary Proceedings --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Disciplinary Proceedings') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="disciplinary"
                :always-show="true"
                :show-service-records="false"
            />
        </div>

        {{-- Deputation --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Deputation') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="deputation"
                :always-show="true"
                :show-service-records="false"
            />
        </div>

        {{-- Education --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Education') }}</h3>
            <x-hrms.employee-education-records
                :employee="$employee"
                :field-grid="$fieldGrid"
                card-class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"
                stack-class="space-y-3"
            />
        </div>

        {{-- Training --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Training') }}</h3>
            <x-hrms.employee-training-records
                :employee="$employee"
                :field-grid="$fieldGrid"
                card-class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"
                stack-class="space-y-3"
            />
        </div>

        {{-- Documents --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Documents') }}</h3>
            <x-hrms.employee-document-records
                :employee="$employee"
                :field-grid="$fieldGrid"
                card-class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"
                stack-class="space-y-3"
            />
        </div>

        {{-- House Requisition --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('House Requisition') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="house_requisition"
                :always-show="true"
                :show-service-records="false"
            />
                </div>

        {{-- Medical Reimbursement --}}
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading">{{ __('Medical Reimbursement') }}</h3>
            <x-hrms.employee-record-history-tables
                :employee="$employee"
                section="medical_reimbursement"
                :always-show="true"
                :show-service-records="false"
            />
        </div>
    </div>
@endif
