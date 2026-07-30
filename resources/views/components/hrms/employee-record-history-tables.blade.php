@props([
    'employee',
    'showServiceRecords' => true,
    'showHrActions' => true,
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    use App\Models\HrmsEmployeeTransfer;
    use App\Support\HrmsDisciplinaryPenalties;
    use App\Support\HrmsHouseRequisitionOptions;
    use App\Support\HrmsMedicalReimbursementOptions;
    use App\Support\HrmsOfficeScope;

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
    $transfers = $employee->relationLoaded('transfers')
        ? $employee->transfers
        : $employee->transfers()->with(HrmsEmployeeTransfer::relationNames())->get();
    $appointmentPeriods = $employee->relationLoaded('appointmentPeriods')
        ? $employee->appointmentPeriods
        : $employee->appointmentPeriods()->with('employeeType')->get();
    $deputations = $employee->relationLoaded('deputations')
        ? $employee->deputations
        : $employee->deputations()->with('deputationAgainstDesignation')->get();
    $postings = $employee->relationLoaded('postings')
        ? $employee->postings
        : $employee->postings()->get();
    $formatDate = fn ($date) => $date?->format('d-m-Y') ?? '—';
    $cardClass = 'rounded-lg border border-slate-200 bg-white p-4 shadow-sm';
    $gridClass = 'hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3';
@endphp

@if($showServiceRecords && $serviceRecords->isNotEmpty())
    <div class="mb-5">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Service records') }}</h4>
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
    </div>
@endif

@if($showHrActions && $postings->isNotEmpty())
    <div class="mb-5">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Postings') }}</h4>
        <div class="space-y-3">
            @foreach($postings as $row)
                <div class="{{ $cardClass }}" wire:key="view-posting-{{ $row->getKey() }}">
                    <dl class="{{ $gridClass }}">
                        <x-hrms.detail-field :label="__('Designation')" :value="$row->sanctionedDesignation ?: $row->workingAsDesignation" />
                        <x-hrms.detail-field :label="__('Office type / place of posting')" :value="HrmsOfficeScope::label($row->officeScope)" />
                        <x-hrms.detail-field :label="__('Period from')" :value="$formatDate($row->dateFrom)" />
                        <x-hrms.detail-field :label="__('Period to')" :value="$row->dateTo ? $formatDate($row->dateTo) : '—'" />
                        <x-hrms.detail-field :label="__('Duration')" :value="$row->duration" />
                        <x-hrms.detail-field :label="__('Current')" :value="$row->isCurrent ? __('Yes') : __('No')" />
                        @if(filled($row->remarks))
                            <x-hrms.detail-field :label="__('Remarks')" :value="$row->remarks" colSpan="full" />
                        @endif
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($showHrActions && ($disciplinary->isNotEmpty() || $houseRequisitions->isNotEmpty() || $medicalReimbursements->isNotEmpty() || $transfers->isNotEmpty() || $appointmentPeriods->isNotEmpty() || $deputations->isNotEmpty()))
    <div class="mb-2">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('HR actions history') }}</h4>
    </div>
@endif

@if($showHrActions && $disciplinary->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Disciplinary proceedings') }}</h5>
        <div class="space-y-3">
            @foreach($disciplinary as $row)
                <div class="{{ $cardClass }}" wire:key="view-disciplinary-{{ $row->getKey() }}">
                    <dl class="{{ $gridClass }}">
                        <x-hrms.detail-field
                            :label="__('Type of penalty')"
                            :value="HrmsDisciplinaryPenalties::typeLabel(in_array($row->severity, ['major', 'minor'], true) ? $row->severity : null)"
                        />
                        <x-hrms.detail-field :label="__('Penalty')" :value="HrmsDisciplinaryPenalties::penaltyLabel($row->actionType)" />
                        <x-hrms.detail-field :label="__('Date of penalty')" :value="$formatDate($row->actionDate)" />
                        <x-hrms.detail-field :label="__('Authority')" :value="$row->authority" />
                        <x-hrms.detail-field :label="__('Remarks')" :value="$row->remarks" colSpan="full" />
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($showHrActions && $houseRequisitions->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('House requisitions') }}</h5>
        <div class="space-y-3">
            @foreach($houseRequisitions as $row)
                <div class="{{ $cardClass }}" wire:key="view-house-{{ $row->getKey() }}">
                    <dl class="{{ $gridClass }}">
                        <x-hrms.detail-field :label="__('Name of employee')" :value="$row->nameOfEmployee" />
                        <x-hrms.detail-field :label="__('Designation')" :value="$row->designation" />
                        <x-hrms.detail-field :label="__('Pay scale grade')" :value="$row->payScaleGrade" />
                        <x-hrms.detail-field :label="__('Employment type')" :value="$row->employmentType" />
                        <x-hrms.detail-field :label="__('Remaining period')" :value="$row->remainingPeriodOfDeputationService" />
                        <x-hrms.detail-field :label="__('Type of accommodation')" :value="HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation)" />
                        @if($row->typeOfAccommodation === HrmsHouseRequisitionOptions::ACCOMMODATION_GOVT)
                            <x-hrms.detail-field
                                :label="__('Accommodation allotted by')"
                                :value="HrmsHouseRequisitionOptions::allottedByOptions()[$row->accommodationAllottedBy] ?? $row->accommodationAllottedBy"
                            />
                            <x-hrms.detail-field :label="__('Allotted accommodation address')" :value="$row->allottedAccommodationAddress" colSpan="full" />
                            <x-hrms.detail-field :label="__('Standard rent rate per month')" :value="$row->standardRentRatePerMonth" />
                            <x-hrms.detail-field :label="__('Paid from')" :value="$formatDate($row->paidFromDate)" />
                            <x-hrms.detail-field :label="__('Paid to')" :value="$formatDate($row->paidToDate)" />
                            <x-hrms.detail-field :label="__('Standard rent paid period')" :value="$row->standardRentPaidPeriod" />
                        @else
                            <x-hrms.detail-field
                                :label="__('Hiring type')"
                                :value="HrmsHouseRequisitionOptions::hiringTypeOptions()[$row->hiringType] ?? $row->hiringType"
                            />
                            <x-hrms.detail-field :label="__('Name of owner')" :value="$row->nameOfOwner" />
                            <x-hrms.detail-field :label="__('Hired house address')" :value="$row->hiredHouseAddress" colSpan="full" />
                            <x-hrms.detail-field :label="__('Lease period (years)')" :value="$row->periodOfLeaseAgreementYears" />
                            <x-hrms.detail-field :label="__('Lease start date')" :value="$formatDate($row->startDateOfLeaseAgreement)" />
                            <x-hrms.detail-field :label="__('Lease end date')" :value="$formatDate($row->endDateOfLeaseAgreement)" />
                            <x-hrms.detail-field :label="__('Hiring rate')" :value="$row->hiringRate" />
                            <x-hrms.detail-field :label="__('Hiring paid from')" :value="$formatDate($row->hiringPaidFromDate)" />
                            <x-hrms.detail-field :label="__('Hiring paid to')" :value="$formatDate($row->hiringPaidToDate)" />
                            <x-hrms.detail-field :label="__('Amount paid for the period')" :value="$row->amountPaidForThePeriod" />
                        @endif
                        <x-hrms.detail-field :label="__('Recorded')" :value="$formatDate($row->createdAt)" />
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($showHrActions && $medicalReimbursements->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Medical reimbursements') }}</h5>
        <div class="space-y-3">
            @foreach($medicalReimbursements as $row)
                <div class="{{ $cardClass }}" wire:key="view-medical-{{ $row->getKey() }}">
                    <dl class="{{ $gridClass }}">
                        <x-hrms.detail-field :label="__('Name of employee')" :value="$row->nameOfEmployee" />
                        <x-hrms.detail-field :label="__('Designation')" :value="$row->designation" />
                        <x-hrms.detail-field :label="__('Pay scale grade')" :value="$row->payScaleGrade" />
                        <x-hrms.detail-field :label="__('Employment type')" :value="$row->employmentType" />
                        <x-hrms.detail-field :label="__('Reimbursement amount')" :value="number_format((float) $row->reimbursementAmount, 2)" />
                        <x-hrms.detail-field :label="__('Date of sanction')" :value="$formatDate($row->dateOfSanction)" />
                        <x-hrms.detail-field :label="__('Nature of treatment')" :value="HrmsMedicalReimbursementOptions::natureLabel($row->natureOfTreatment)" />
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($showHrActions && $transfers->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Transfers') }}</h5>
        <div class="space-y-3">
            @foreach($transfers as $row)
                <div class="{{ $cardClass }}" wire:key="view-transfer-{{ $row->getKey() }}">
                    <dl class="{{ $gridClass }}">
                        <x-hrms.detail-field :label="__('From placement')" :value="$row->fromPlacementSummary()" colSpan="full" />
                        <x-hrms.detail-field :label="__('To placement')" :value="$row->toPlacementSummary()" colSpan="full" />
                        <x-hrms.detail-field :label="__('Effective date')" :value="$formatDate($row->effectiveDate)" />
                        <x-hrms.detail-field :label="__('Order number')" :value="$row->orderNumber" />
                        <x-hrms.detail-field :label="__('Order date')" :value="$formatDate($row->orderDate)" />
                        <x-hrms.detail-field :label="__('Status')" :value="ucfirst((string) $row->status)" />
                        <x-hrms.detail-field :label="__('Reason')" :value="$row->reason" colSpan="full" />
                        <x-hrms.detail-field :label="__('Remarks')" :value="$row->remarks" colSpan="full" />
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($showHrActions && $appointmentPeriods->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Appointment periods / extensions') }}</h5>
        <div class="space-y-3">
            @foreach($appointmentPeriods as $row)
                <div class="{{ $cardClass }}" wire:key="view-appointment-{{ $row->getKey() }}">
                    <dl class="{{ $gridClass }}">
                        <x-hrms.detail-field :label="__('Employment type')" :value="$row->employeeTypeLabel()" />
                        <x-hrms.detail-field :label="__('Details')" :value="$row->positionAtDeparture" />
                        <x-hrms.detail-field :label="__('Period from')" :value="$formatDate($row->periodFrom)" />
                        <x-hrms.detail-field :label="__('Period to')" :value="$formatDate($row->periodTo)" />
                        <x-hrms.detail-field :label="__('Extension from')" :value="$row->extensionFrom ? $formatDate($row->extensionFrom) : null" />
                        <x-hrms.detail-field :label="__('Extension to')" :value="$row->extensionTo ? $formatDate($row->extensionTo) : null" />
                        <x-hrms.detail-field :label="__('Status')" :value="ucfirst((string) $row->status)" />
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($showHrActions && $deputations->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Deputations') }}</h5>
        <div class="space-y-3">
            @foreach($deputations as $row)
                <div class="{{ $cardClass }}" wire:key="view-deputation-{{ $row->getKey() }}">
                    <dl class="{{ $gridClass }}">
                        <x-hrms.detail-field :label="__('Parent office')" :value="$row->parentOffice" />
                        <x-hrms.detail-field :label="__('Designation in parent office')" :value="$row->parentOfficeDesignation" />
                        <x-hrms.detail-field :label="__('Pay scale in parent office')" :value="$row->parentOfficePayScale" />
                        <x-hrms.detail-field :label="__('Deputation against the post of')" :value="$row->deputationAgainstDesignation?->name" />
                        <x-hrms.detail-field :label="__('Pay scale in NAVTTC')" :value="$row->payScaleInNavttc" />
                        <x-hrms.detail-field :label="__('Initial deputation period (years)')" :value="$row->initialDeputationPeriodYears" />
                        <x-hrms.detail-field :label="__('Date of joining in NAVTTC')" :value="$formatDate($row->dateOfJoiningInNavttc)" />
                        <x-hrms.detail-field :label="__('Completion date')" :value="$formatDate($row->dateOfCompletionOfDeputation)" />
                        <x-hrms.detail-field :label="__('Expiry date')" :value="$formatDate($row->dateOfExpiryOfDeputation)" />
                        <x-hrms.detail-field :label="__('Status')" :value="ucfirst((string) $row->status)" />
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
@endif
