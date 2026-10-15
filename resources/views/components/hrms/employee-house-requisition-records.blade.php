@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-white p-3',
    'stackClass' => 'space-y-2',
])

@php
    use App\Support\HrmsHouseRequisitionOptions;

    /** @var \App\Models\HrmsEmployee $employee */
    $rows = $employee->relationLoaded('houseRequisitions')
        ? $employee->houseRequisitions
        : $employee->houseRequisitions()->orderByDesc('id')->get();

    $formatDate = static function ($value): ?string {
        if (! filled($value)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    };
@endphp

@if($rows->isNotEmpty())
    {{-- Nested ad-accordion panels; children stay closed until the user expands one. --}}
    <div
        class="{{ $stackClass }} hrms-house-requisitions-view-accordion"
        x-data="{
            openKey: '',
            toggle(key) {
                this.openKey = this.openKey === key ? '' : key;
            },
            isOpen(key) {
                return this.openKey === key;
            },
        }"
    >
        <div class="ad-accordion space-y-2">
            @foreach($rows as $row)
                @php
                    $key = (string) $row->getKey();
                    $index = $loop->iteration;
                    $typeLabel = HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation);
                    $headerTitle = filled($typeLabel) && $typeLabel !== '—'
                        ? __('House Requisition :n — :type', ['n' => $index, 'type' => $typeLabel])
                        : __('House Requisition :n', ['n' => $index]);
                    $isGovt = HrmsHouseRequisitionOptions::isGovernmentOwned($row->typeOfAccommodation);
                    $paidFrom = $formatDate($row->paidFromDate ?? $row->hiringPaidFromDate);
                    $paidTo = $formatDate($row->paidToDate ?? $row->hiringPaidToDate);
                @endphp
                <div
                    wire:key="view-house-requisition-{{ $key }}"
                    class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
                    :class="isOpen(@js($key)) ? 'is-open' : ''"
                >
                    <button
                        type="button"
                        class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                        @click="toggle(@js($key))"
                        :aria-expanded="isOpen(@js($key))"
                    >
                        <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                            {{ $index }}
                        </div>
                        <div class="ad-step-title-wrap min-w-0 flex-1">
                            <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                            <div class="ad-step-sub text-xs text-slate-500 mt-0.5">
                                @if(filled($typeLabel) && $typeLabel !== '—')
                                    {{ $typeLabel }}
                                @else
                                    {{ __('Expand to view') }}
                                @endif
                                @if(filled($paidFrom) || filled($paidTo))
                                    · {{ $paidFrom ?: '—' }} → {{ $paidTo ?: '—' }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div x-show="isOpen(@js($key))" x-cloak class="ad-step-panel border-t border-slate-100">
                        <div class="ad-step-body-inner p-4">
                            <dl class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Remaining period of deputation / Service')" :value="$row->remainingPeriodOfDeputationService" />
                                <x-hrms.detail-field :label="__('Type of Accommodation')" :value="$typeLabel" />
                                @if($isGovt)
                                    <x-hrms.detail-field
                                        :label="__('Accommodation allotted by')"
                                        :value="HrmsHouseRequisitionOptions::allottedByOptions()[$row->accommodationAllottedBy] ?? $row->accommodationAllottedBy"
                                    />
                                    <x-hrms.detail-field :label="__('Allotted accommodation Address')" :value="$row->allottedAccommodationAddress" colSpan="full" />
                                    <x-hrms.detail-field :label="__('Standard Rent rate (Per month)')" :value="$row->standardRentRatePerMonth" />
                                    <x-hrms.detail-field :label="__('Paid from (date)')" :value="$formatDate($row->paidFromDate)" />
                                    <x-hrms.detail-field :label="__('Paid To (date)')" :value="$formatDate($row->paidToDate)" />
                                    <x-hrms.detail-field :label="__('Standard Rent paid period')" :value="$row->standardRentPaidPeriod" />
                                @else
                                    <x-hrms.detail-field
                                        :label="__('Type')"
                                        :value="HrmsHouseRequisitionOptions::hiringTypeOptions()[$row->hiringType] ?? $row->hiringType"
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
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No house requisitions recorded yet.') }}</p>
@endif
