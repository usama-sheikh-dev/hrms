@props([
    'employee',
    'showServiceRecords' => true,
    'showHrActions' => true,
    /** When set, only render that module: posting|service_records|family_tree|extension|death_case|charges|promotion|time_scale|disciplinary|deputation|house_requisition|medical_reimbursement */
    'section' => null,
    'alwaysShow' => false,
    /** Module keys to skip when rendering the full (section=null) history block */
    'omitSections' => [],
    'roleLabel' => null,
    'postedFrom' => null,
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    use App\Support\HrmsDeathCaseOptions;
    use App\Support\HrmsEmployeeViewData;
    use App\Support\HrmsHouseRequisitionOptions;
    use App\Support\HrmsMedicalReimbursementOptions;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $serviceRecords = $employee->relationLoaded('serviceRecords')
        ? $employee->serviceRecords
        : $employee->serviceRecords()->get();
    $disciplinary = $employee->relationLoaded('disciplinaryActions')
        ? $employee->disciplinaryActions
        : $employee->disciplinaryActions()->get();
    $houseRequisitions = $employee->relationLoaded('houseRequisitions')
        ? $employee->houseRequisitions
        : $employee->houseRequisitions()->get();
    $medicalReimbursements = $employee->relationLoaded('medicalReimbursements')
        ? $employee->medicalReimbursements
        : $employee->medicalReimbursements()->get();
    $appointmentPeriods = ($employee->relationLoaded('extensions')
        ? $employee->extensions
        : $employee->extensions()->with('employeeType')->get()
    )->filter(fn ($row) => method_exists($row, 'isExtensionRecord') ? $row->isExtensionRecord() : true)
        ->values();
    $deputationOuts = $employee->relationLoaded('deputationOuts')
        ? $employee->deputationOuts
        : $employee->deputationOuts()->get();
    $postings = ($employee->relationLoaded('postings')
        ? $employee->postings
        : $employee->postings()->get()
    );
    $postings->loadMissing([
        'orgHead',
        'orgRegionalOffice',
        'orgSubOffice',
        'orgWing',
        'orgSection',
        'orgSubSection1',
        'orgSubSection2',
        'designation',
        'opsDesignation.payScale',
    ]);
    $deathCases = ($employee->relationLoaded('deathCases')
        ? $employee->deathCases
        : $employee->deathCases()->get()
    );
    $deathCases->loadMissing('deathCause');
    $charges = $employee->relationLoaded('charges')
        ? $employee->charges
        : $employee->charges()->with(['chargeType', 'designation'])->get();
    $promotions = $employee->relationLoaded('promotions')
        ? $employee->promotions
        : $employee->promotions()->with(['oldDesignation', 'newDesignation', 'oldPayScale', 'newPayScale'])->orderByDesc('promotionDate')->orderByDesc('id')->get();
    $promotions->loadMissing(['oldDesignation', 'newDesignation', 'oldPayScale', 'newPayScale']);
    $timeScales = $employee->relationLoaded('timeScales')
        ? $employee->timeScales
        : $employee->timeScales()->with(['designation', 'oldPayScale', 'newPayScale'])->orderByDesc('effectiveDate')->orderByDesc('id')->get();
    $timeScales->loadMissing(['designation', 'oldPayScale', 'newPayScale']);
    $familyMembers = $employee->relationLoaded('familyMembers')
        ? $employee->familyMembers
        : $employee->familyMembers()->get();
    $emptyValue = __('N/A');
    $formatDate = fn ($date) => $date?->format('d-m-Y') ?? $emptyValue;
    $yesNoLabel = fn (?string $value): string => match ($value) {
        'yes' => __('Yes'),
        'no' => __('No'),
        default => $emptyValue,
    };
    $yearsLabel = function ($years): ?string {
        if (! filled($years)) {
            return null;
        }

        $count = (int) $years;

        return $count.' '.($count === 1 ? __('year') : __('years'));
    };
    $cardClass = 'rounded-lg border border-slate-200 bg-white p-4 shadow-sm';
    $gridClass = 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3';
    $empty = fn (string $message) => '<p class="text-sm text-slate-500 mb-0">'.e($message).'</p>';
    $omitSections = collect($omitSections)->filter()->values()->all();
    $show = fn (?string $key): bool => ($section === null || $section === $key) && ! in_array($key, $omitSections, true);
    $isSectionMode = filled($section);
    $employee->loadMissing(['contractPsdp.project', 'shortTermDetail.project']);
    $placementLabels = HrmsEmployeeViewData::placementFieldLabels();
    $organogramViewFields = function (object $record, string $sidePrefix = '') use ($placementLabels): array {
        $relation = function (string $name) use ($sidePrefix): string {
            return $sidePrefix === '' ? $name : $sidePrefix.ucfirst($name);
        };

        return [
            ['label' => $placementLabels[HrmsOrganogram::LEVEL_HEAD] ?? __('Head'), 'value' => $record->{$relation('orgHead')}?->name],
            [
                'label' => $placementLabels[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? __('Regional Office'),
                'value' => filled($record->{$relation('orgRegionalOffice')}?->name ?? null)
                    ? \App\Support\HrmsOfficeScope::formatOfficeBranchLabel((string) $record->{$relation('orgRegionalOffice')}->name, 'RO')
                    : null,
            ],
            [
                'label' => $placementLabels[HrmsOrganogram::LEVEL_SUB_OFFICE] ?? __('Sub Office'),
                'value' => filled($record->{$relation('orgSubOffice')}?->name ?? null)
                    ? \App\Support\HrmsOfficeScope::formatOfficeBranchLabel((string) $record->{$relation('orgSubOffice')}->name, 'SO')
                    : null,
            ],
            ['label' => $placementLabels[HrmsOrganogram::LEVEL_WING] ?? __('Wing'), 'value' => $record->{$relation('orgWing')}?->name],
            ['label' => $placementLabels[HrmsOrganogram::LEVEL_SECTION] ?? __('Director'), 'value' => $record->{$relation('orgSection')}?->name],
            ['label' => $placementLabels[HrmsOrganogram::LEVEL_SUB_SECTION_1] ?? __('Deputy Director'), 'value' => $record->{$relation('orgSubSection1')}?->name],
            ['label' => $placementLabels[HrmsOrganogram::LEVEL_SUB_SECTION_2] ?? __('Assistant Director'), 'value' => $record->{$relation('orgSubSection2')}?->name],
        ];
    };
@endphp

@if($show('family_tree') && ($familyMembers->isNotEmpty() || ($alwaysShow && $section === 'family_tree')))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Family Tree') }}</h4>
        @endunless
        @if($familyMembers->isNotEmpty())
            <div class="{{ $cardClass }} overflow-x-auto">
                <table class="w-full text-sm mb-0">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">
                            <th class="py-2 pe-4 font-semibold">{{ __('Name') }}</th>
                            <th class="py-2 pe-4 font-semibold">{{ __('Date of Birth') }}</th>
                            <th class="py-2 pe-4 font-semibold">{{ __('Gender') }}</th>
                            <th class="py-2 font-semibold">{{ __('Relationship') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($familyMembers as $row)
                            <tr
                                wire:key="view-family-{{ $row->getKey() }}"
                                @class(['border-b border-slate-100' => ! $loop->last])
                            >
                                <td class="py-3 pe-4 text-slate-800 font-medium align-top">{{ $row->name ?: $emptyValue }}</td>
                                <td class="py-3 pe-4 text-slate-700 align-top">{{ $formatDate($row->dateOfBirth) }}</td>
                                <td class="py-3 pe-4 text-slate-700 align-top">{{ \App\Models\HrmsEmployeeFamilyMember::genderLabel($row->gender) }}</td>
                                <td class="py-3 text-slate-700 align-top">{{ \App\Models\HrmsEmployeeFamilyMember::relationshipLabel($row->relationship) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No family members recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('service_records') && $showServiceRecords && ($serviceRecords->isNotEmpty() || ($alwaysShow && ($section === 'service_records' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Service records') }}</h4>
        @endunless
        @if($serviceRecords->isNotEmpty())
            <div class="space-y-3">
                @foreach($serviceRecords as $row)
                    <div class="{{ $cardClass }}" wire:key="view-service-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Designation')" :value="$row->sanctionedDesignation" />
                            <x-hrms.detail-field :label="__('Working as')" :value="$row->workingAsDesignation" />
                            <x-hrms.detail-field :label="__('From')" :value="$formatDate($row->dateFrom)" />
                            <x-hrms.detail-field :label="__('To')" :value="$row->dateTo ? $formatDate($row->dateTo) : __('Present')" />
                            <x-hrms.detail-field :label="__('Current posting')" :value="$row->isCurrent ? __('Yes') : __('No')" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No service records recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('posting') && $showHrActions && ($postings->isNotEmpty() || ($alwaysShow && ($section === 'posting' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Postings') }}</h4>
        @endunless
        @if($postings->isNotEmpty())
            <div class="space-y-3">
                @foreach($postings->sortByDesc(fn ($row) => [(int) $row->isCurrent, $row->dateFrom?->timestamp ?? 0, (int) $row->getKey()])->values() as $row)
                    @php
                        $postingPlacement = $organogramViewFields($row);
                        $postingHeading = $row->isCurrent ? __('Current posting') : __('Previous posting');
                    @endphp
                    <div class="{{ $cardClass }}" wire:key="view-posting-{{ $row->getKey() }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-0">{{ $postingHeading }}</p>
                            <span @class([
                                'badge text-[11px]',
                                'bg-success/10 text-success' => $row->isCurrent,
                                'bg-secondary/10 text-secondary' => ! $row->isCurrent,
                            ])>
                                {{ $row->isCurrent ? __('Current') : __('Previous') }}
                            </span>
                        </div>
                        <dl class="{{ $gridClass }}">
                            @if(filled($roleLabel) && $row->isCurrent)
                                <x-hrms.detail-field :label="__('Designation in NAVTTC')" :value="$roleLabel" />
                            @endif
                            @if($row->isCurrent && filled($employee->resolvedProject()?->name))
                                <x-hrms.detail-field :label="__('Project Name')" :value="$employee->resolvedProject()?->name" />
                            @endif
                            <x-hrms.detail-field :label="__('Designation / post')" :value="$row->designation?->name" />
                            <x-hrms.detail-field :label="__('Place of Posting')" :value="HrmsOfficeScope::label($row->officeScope)" />
                            @foreach($postingPlacement as $placementField)
                                @if(filled($placementField['value'] ?? null))
                                    <x-hrms.detail-field
                                        :label="$placementField['label']"
                                        :value="$placementField['value']"
                                        :empty="$emptyValue"
                                    />
                                @endif
                            @endforeach
                            @if($row->isCurrent)
                                <x-hrms.detail-field
                                    :label="__('Previous posting / Posted from')"
                                    :value="$postedFrom"
                                    colSpan="full"
                                    :empty="$emptyValue"
                                />
                            @endif
                            <x-hrms.detail-field :label="__('Period From')" :value="$formatDate($row->dateFrom)" />
                            <x-hrms.detail-field :label="__('Period To')" :value="$row->dateTo ? $formatDate($row->dateTo) : ($row->isCurrent ? __('Present') : $emptyValue)" />
                            <x-hrms.detail-field :label="__('Duration')" :value="$row->duration" />
                            @if($row->opsEnabled)
                                <x-hrms.detail-field
                                    :label="__('Own Pay Scale')"
                                    :value="__('Yes')"
                                />
                                <x-hrms.detail-field
                                    :label="__('OPS Pay Scale')"
                                    :value="$row->opsDesignation?->payScaleLabel()"
                                />
                                <x-hrms.detail-field
                                    :label="__('OPS Designation')"
                                    :value="$row->opsDesignation?->name"
                                />
                            @endif
                            @if(filled($row->remarks))
                                <x-hrms.detail-field :label="__('Description')" :value="$row->remarks" colSpan="full" />
                            @endif
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No posting records recorded yet.')) !!}
        @endif
    </div>
@endif

@if($showHrActions && ! $isSectionMode && ($disciplinary->isNotEmpty() || $houseRequisitions->isNotEmpty() || $medicalReimbursements->isNotEmpty() || $appointmentPeriods->isNotEmpty() || $deputationOuts->isNotEmpty() || $deathCases->isNotEmpty()))
    <div class="mb-2">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('HR actions history') }}</h4>
    </div>
@endif

@if($show('disciplinary') && $showHrActions && ($disciplinary->isNotEmpty() || ($alwaysShow && ($section === 'disciplinary' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Disciplinary proceedings') }}</h5>
        @endunless
        @if($disciplinary->isNotEmpty())
            <div class="space-y-3">
                @foreach($disciplinary as $row)
                    <div class="{{ $cardClass }}" wire:key="view-disciplinary-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field
                                :label="__('Type of penalty')"
                                :value="$row->typeDisplayName()"
                            />
                            <x-hrms.detail-field :label="__('Penalty')" :value="$row->penaltyDisplayName()" />
                            <x-hrms.detail-field :label="__('Date of penalty')" :value="$formatDate($row->actionDate)" />
                            <x-hrms.detail-field :label="__('Authority')" :value="$row->authority" />
                            <x-hrms.detail-field :label="__('Remarks')" :value="$row->remarks" colSpan="full" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No disciplinary proceedings recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('house_requisition') && $showHrActions && ($houseRequisitions->isNotEmpty() || ($alwaysShow && ($section === 'house_requisition' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('House requisitions') }}</h5>
        @endunless

        @if($houseRequisitions->isNotEmpty())
            <div class="space-y-3">
                @foreach($houseRequisitions as $row)
                    <div class="{{ $cardClass }}" wire:key="view-house-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Remaining period of deputation / Service')" :value="$row->remainingPeriodOfDeputationService" />
                            <x-hrms.detail-field :label="__('Type of Accommodation')" :value="HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation)" />
                            @if(HrmsHouseRequisitionOptions::isGovernmentOwned($row->typeOfAccommodation))
                                <x-hrms.detail-field
                                    :label="__('Accommodation allotted by')"
                                    :value="HrmsHouseRequisitionOptions::allottedByLabel($row->accommodationAllottedBy)"
                                />
                                <x-hrms.detail-field :label="__('Allotted accommodation Address')" :value="$row->allottedAccommodationAddress" colSpan="full" />
                                <x-hrms.detail-field :label="__('Standard Rent rate (Per month)')" :value="$row->standardRentRatePerMonth" />
                                <x-hrms.detail-field :label="__('Paid from (date)')" :value="$formatDate($row->paidFromDate)" />
                                <x-hrms.detail-field :label="__('Paid To (date)')" :value="$formatDate($row->paidToDate)" />
                                <x-hrms.detail-field :label="__('Standard Rent paid period')" :value="$row->standardRentPaidPeriod" />
                            @else
                                <x-hrms.detail-field
                                    :label="__('Type')"
                                    :value="HrmsHouseRequisitionOptions::hiringTypeLabel($row->hiringType)"
                                />
                                <x-hrms.detail-field :label="__('Name of Owner')" :value="$row->nameOfOwner" />
                                <x-hrms.detail-field :label="__('Hired house Address')" :value="$row->hiredHouseAddress" colSpan="full" />
                                <x-hrms.detail-field :label="__('Period of Lease agreement (Years)')" :value="$row->periodOfLeaseAgreementYears" />
                                <x-hrms.detail-field :label="__('Start date of Lease agreement')" :value="$formatDate($row->startDateOfLeaseAgreement)" />
                                <x-hrms.detail-field :label="__('End date of Lease agreement')" :value="$formatDate($row->endDateOfLeaseAgreement)" />
                                <x-hrms.detail-field :label="__('Hiring Rate')" :value="$row->hiringRate" />
                                <x-hrms.detail-field :label="__('Paid from')" :value="$formatDate($row->hiringPaidFromDate)" />
                                <x-hrms.detail-field :label="__('Paid To')" :value="$formatDate($row->hiringPaidToDate)" />
                                <x-hrms.detail-field :label="__('Amount paid for the period')" :value="$row->amountPaidForThePeriod" />
                            @endif
                            <x-hrms.detail-field :label="__('Recorded')" :value="$formatDate($row->createdAt)" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No house requisitions recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('medical_reimbursement') && $showHrActions && ($medicalReimbursements->isNotEmpty() || ($alwaysShow && ($section === 'medical_reimbursement' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Medical reimbursements') }}</h5>
        @endunless

        @if($medicalReimbursements->isNotEmpty())
            <div class="space-y-3">
                @foreach($medicalReimbursements as $row)
                    <div class="{{ $cardClass }}" wire:key="view-medical-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Re-imbursement Amount')" :value="number_format((float) $row->reimbursementAmount, 2)" />
                            <x-hrms.detail-field :label="__('Date of Latter')" :value="$formatDate($row->dateOfLatter)" />
                            <x-hrms.detail-field :label="__('Nature of Treatment')" :value="HrmsMedicalReimbursementOptions::natureLabel($row->natureOfTreatment)" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No medical reimbursements recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('extension') && $showHrActions && ($appointmentPeriods->isNotEmpty() || ($alwaysShow && ($section === 'extension' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Extensions') }}</h5>
        @endunless
        @if($appointmentPeriods->isNotEmpty())
            <div class="space-y-3">
                @foreach($appointmentPeriods as $row)
                    @php
                        $formatAnyDate = function ($value) use ($formatDate) {
                            if ($value instanceof \Carbon\CarbonInterface) {
                                return $formatDate($value);
                            }
                            if (! filled($value)) {
                                return null;
                            }
                            try {
                                return \Carbon\Carbon::parse((string) $value)->format('d-m-Y');
                            } catch (\Throwable) {
                                return (string) $value;
                            }
                        };
                        $periodFrom = $formatAnyDate($row->extensionFrom);
                        $periodTo = $formatAnyDate($row->extensionTo);
                        $monthsLabel = method_exists($row, 'monthsLabel') ? $row->monthsLabel() : null;
                    @endphp
                    <div class="{{ $cardClass }}" wire:key="view-extension-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Start Date')" :value="$periodFrom" />
                            <x-hrms.detail-field :label="__('Months')" :value="$monthsLabel" />
                            <x-hrms.detail-field :label="__('End Date')" :value="$periodTo" />
                            <x-hrms.detail-field :label="__('Status')" :value="ucfirst((string) ($row->status ?? ''))" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No extensions recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('deputation') && $showHrActions && ($deputationOuts->isNotEmpty() || ($alwaysShow && ($section === 'deputation' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Deputation (Out)') }}</h5>
        @endunless
        @if($deputationOuts->isNotEmpty())
            <div class="space-y-3">
                @foreach($deputationOuts as $row)
                    <div class="{{ $cardClass }}" wire:key="view-deputation-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Borrowing department')" :value="$row->borrowingDepartment" />
                            <x-hrms.detail-field :label="__('Pay scale')" :value="$row->payScale" />
                            <x-hrms.detail-field :label="__('Designation')" :value="$row->designation" />
                            <x-hrms.detail-field :label="__('Deputation Out Period')" :value="$yearsLabel($row->deputationPeriodYears)" />
                            <x-hrms.detail-field :label="__('Start Date')" :value="$formatDate($row->startDate)" />
                            <x-hrms.detail-field :label="__('End Date')" :value="$formatDate($row->endDate)" />
                            <x-hrms.detail-field :label="__('Status')" :value="ucfirst((string) $row->status)" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No Deputation Out records yet.')) !!}
        @endif
    </div>
@endif

@if($show('death_case') && $showHrActions && ($deathCases->isNotEmpty() || ($alwaysShow && ($section === 'death_case' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Death cases') }}</h5>
        @endunless
        @if($deathCases->isNotEmpty())
            <div class="space-y-3">
                @foreach($deathCases as $row)
                    <div class="{{ $cardClass }}" wire:key="view-death-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Date of Death')" :value="$formatDate($row->dateOfDeath)" />
                            <x-hrms.detail-field :label="__('Place of Death')" :value="$row->placeOfDeath" />
                            <x-hrms.detail-field
                                :label="__('Cause of Death')"
                                :value="$row->deathCause?->name ?? HrmsDeathCaseOptions::causeLabel($row->deathCauseId)"
                            />
                            <x-hrms.detail-field :label="__('Death Certificate No.')" :value="$row->deathCertificateNo" />
                            <x-hrms.detail-field :label="__('Date of Intimation')" :value="$formatDate($row->intimationDate)" />
                            <x-hrms.detail-field :label="__('Remarks')" :value="$row->remarks" colSpan="full" />
                            @if(filled($row->documentPath))
                                <x-hrms.detail-field :label="__('Death Certificate / Supporting Document')">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-0.5"
                                        title="{{ __('View document') }}"
                                        aria-label="{{ __('View document') }}"
                                        onclick="window.openMediaPreview && window.openMediaPreview(@js(__('Death Certificate / Supporting Document')), @js((string) $row->documentPath))"
                                    >
                                        <i class="ri-eye-line me-1"></i>{{ __('View') }}
                                    </button>
                                </x-hrms.detail-field>
                            @endif
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No death cases recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('charges') && $showHrActions && ($charges->isNotEmpty() || ($alwaysShow && ($section === 'charges' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Charges') }}</h5>
        @endunless
        @if($charges->isNotEmpty())
            <div class="space-y-3">
                @foreach($charges as $row)
                    <div class="{{ $cardClass }}" wire:key="view-charge-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Type of Charge')" :value="method_exists($row, 'chargeTypeLabel') ? $row->chargeTypeLabel() : ($row->chargeType?->name ?? null)" />
                            <x-hrms.detail-field :label="__('Designation')" :value="$row->designation?->name" />
                            <x-hrms.detail-field :label="__('Place of Posting')" :value="filled($row->officeScope) ? \App\Support\HrmsOfficeScope::label((string) $row->officeScope) : null" />
                            <x-hrms.detail-field :label="__('Start Date')" :value="$formatDate($row->startDate)" />
                            <x-hrms.detail-field :label="__('End Date')" :value="$formatDate($row->endDate)" />
                            <x-hrms.detail-field :label="__('Duration')" :value="method_exists($row, 'durationLabel') ? $row->durationLabel() : null" />
                            <x-hrms.detail-field :label="__('Status')" :value="ucfirst((string) ($row->status ?? ''))" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No charges recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('promotion') && $showHrActions && ($promotions->isNotEmpty() || ($alwaysShow && ($section === 'promotion' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Promotion history') }}</h5>
        @endunless
        @if($promotions->isNotEmpty())
            <div class="space-y-3">
                @foreach($promotions as $row)
                    @php
                        $closedCharges = is_array($row->closedChargesSnapshot) ? $row->closedChargesSnapshot : [];
                        $closedChargeLabels = collect($closedCharges)
                            ->map(fn ($c) => trim((string) ($c['chargeType'] ?? '')))
                            ->filter()
                            ->implode(', ');
                        $closedPosting = is_array($row->closedPostingSnapshot) ? $row->closedPostingSnapshot : null;
                        $closedPostingLabel = null;
                        if (is_array($closedPosting)) {
                            $place = trim((string) ($closedPosting['placeOfPostingName'] ?? ''));
                            $desig = trim((string) ($closedPosting['designationName'] ?? ''));
                            $closedPostingLabel = $place !== ''
                                ? $place.($desig !== '' ? ' · '.$desig : '')
                                : ($desig !== '' ? $desig : __('Closed'));
                            if (filled($closedPosting['dateFrom'] ?? null) || filled($closedPosting['dateTo'] ?? null)) {
                                $from = filled($closedPosting['dateFrom'] ?? null)
                                    ? \Carbon\Carbon::parse($closedPosting['dateFrom'])->format('d-m-Y')
                                    : '—';
                                $to = filled($closedPosting['dateTo'] ?? null)
                                    ? \Carbon\Carbon::parse($closedPosting['dateTo'])->format('d-m-Y')
                                    : '—';
                                $closedPostingLabel .= ' ('.$from.' → '.$to.')';
                            }
                        }
                        $closedExtension = is_array($row->closedExtensionSnapshot) ? $row->closedExtensionSnapshot : null;
                        $closedExtensionLabel = null;
                        if (is_array($closedExtension)) {
                            $from = filled($closedExtension['extensionFrom'] ?? null)
                                ? \Carbon\Carbon::parse($closedExtension['extensionFrom'])->format('d-m-Y')
                                : '—';
                            $to = filled($closedExtension['extensionTo'] ?? null)
                                ? \Carbon\Carbon::parse($closedExtension['extensionTo'])->format('d-m-Y')
                                : '—';
                            $closedExtensionLabel = $from.' → '.$to;
                        }
                    @endphp
                    <div class="{{ $cardClass }}" wire:key="view-promotion-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Promotion date')" :value="$formatDate($row->promotionDate)" />
                            <x-hrms.detail-field :label="__('Old designation')" :value="$row->oldDesignation?->name" />
                            <x-hrms.detail-field :label="__('Old BPS')" :value="$row->oldPayScale?->name" />
                            <x-hrms.detail-field :label="__('New designation')" :value="$row->newDesignation?->name" />
                            <x-hrms.detail-field :label="__('New BPS')" :value="$row->newPayScale?->name" />
                            <x-hrms.detail-field :label="__('Closed posting')" :value="$closedPostingLabel" />
                            <x-hrms.detail-field :label="__('Closed charge(s)')" :value="$closedChargeLabels !== '' ? $closedChargeLabels : null" />
                            <x-hrms.detail-field :label="__('Closed extension')" :value="$closedExtensionLabel" />
                            <x-hrms.detail-field :label="__('Recorded at')" :value="$row->performedAt?->format('d-m-Y H:i') ?? null" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No promotions recorded yet.')) !!}
        @endif
    </div>
@endif

@if($show('time_scale') && $showHrActions && ($timeScales->isNotEmpty() || ($alwaysShow && ($section === 'time_scale' || $section === null))))
    <div @class(['mb-5' => ! $isSectionMode])>
        @unless($isSectionMode)
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Time Scale history') }}</h5>
        @endunless
        @if($timeScales->isNotEmpty())
            <div class="space-y-3">
                @foreach($timeScales as $row)
                    <div class="{{ $cardClass }}" wire:key="view-time-scale-{{ $row->getKey() }}">
                        <dl class="{{ $gridClass }}">
                            <x-hrms.detail-field :label="__('Effective date')" :value="$formatDate($row->effectiveDate)" />
                            <x-hrms.detail-field :label="__('Designation')" :value="$row->designation?->name" />
                            <x-hrms.detail-field :label="__('From BPS')" :value="$row->oldPayScale?->name" />
                            <x-hrms.detail-field :label="__('To BPS (Time Scale)')" :value="$row->newPayScale?->name" />
                            <x-hrms.detail-field :label="__('Remarks')" :value="$row->remarks" colSpan="full" />
                            <x-hrms.detail-field :label="__('Recorded at')" :value="$row->performedAt?->format('d-m-Y H:i') ?? null" />
                        </dl>
                    </div>
                @endforeach
            </div>
        @elseif($alwaysShow)
            {!! $empty(__('No Time Scale records yet.')) !!}
        @endif
    </div>
@endif
