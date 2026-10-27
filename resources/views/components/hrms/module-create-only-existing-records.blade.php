{{--
  Create-only More pages: parent accordion matching View Employee.
  Shown even when count is 0 (empty state), above the Add new Record card.
  type: disciplinary|training|documents|posting|service_records|deputation|charges|promotion|time_scale|death_case|medical_reimbursement|house_requisition
--}}
@props([
    'show' => false,
    'employee' => null,
    'type' => 'disciplinary',
    'wireKey' => null,
])

@php
    use App\Support\HrmsEmployeeViewData;

    /** @var \App\Models\HrmsEmployee|null $employee */
    $type = (string) $type;
    $show = (bool) $show && $employee !== null;

    $count = 0;
    if ($show) {
        $count = (int) match ($type) {
            'training' => $employee->relationLoaded('trainings')
                ? $employee->trainings->count()
                : $employee->trainings()->count(),
            'documents' => $employee->relationLoaded('documents')
                ? $employee->documents->count()
                : $employee->documents()->count(),
            'posting' => $employee->relationLoaded('postings')
                ? $employee->postings->count()
                : $employee->postings()->count(),
            'service_records' => $employee->relationLoaded('serviceRecords')
                ? $employee->serviceRecords->count()
                : $employee->serviceRecords()->count(),
            'deputation' => $employee->relationLoaded('deputationOuts')
                ? $employee->deputationOuts->count()
                : $employee->deputationOuts()->count(),
            'charges' => $employee->relationLoaded('charges')
                ? $employee->charges->count()
                : $employee->charges()->count(),
            'promotion' => $employee->relationLoaded('promotions')
                ? $employee->promotions->count()
                : $employee->promotions()->count(),
            'time_scale' => $employee->relationLoaded('timeScales')
                ? $employee->timeScales->count()
                : $employee->timeScales()->count(),
            'death_case' => $employee->relationLoaded('deathCases')
                ? $employee->deathCases->count()
                : $employee->deathCases()->count(),
            'medical_reimbursement' => $employee->relationLoaded('medicalReimbursements')
                ? $employee->medicalReimbursements->count()
                : $employee->medicalReimbursements()->count(),
            'house_requisition' => $employee->relationLoaded('houseRequisitions')
                ? $employee->houseRequisitions->count()
                : $employee->houseRequisitions()->count(),
            default => $employee->relationLoaded('disciplinaryActions')
                ? $employee->disciplinaryActions->count()
                : $employee->disciplinaryActions()->count(),
        };
    }

    $meta = match ($type) {
        'training' => [
            'stepKey' => 'training-existing-records',
            'icon' => 'ri-graduation-cap-line',
            'title' => __('Training'),
        ],
        'documents' => [
            'stepKey' => 'documents-existing-records',
            'icon' => 'ri-folder-user-line',
            'title' => __('Documents'),
        ],
        'posting' => [
            'stepKey' => 'posting-existing-records',
            'icon' => 'ri-building-line',
            'title' => __('Posting/Transfer Details'),
        ],
        'service_records' => [
            'stepKey' => 'service-records-existing-records',
            'icon' => 'ri-file-list-3-line',
            'title' => __('Service Records'),
        ],
        'deputation' => [
            'stepKey' => 'deputation-existing-records',
            'icon' => 'ri-exchange-line',
            'title' => __('Deputation (Out)'),
        ],
        'charges' => [
            'stepKey' => 'charges-existing-records',
            'icon' => 'ri-file-list-2-line',
            'title' => __('Charges'),
        ],
        'promotion' => [
            'stepKey' => 'promotion-existing-records',
            'icon' => 'ri-arrow-up-circle-line',
            'title' => __('Promotion'),
        ],
        'time_scale' => [
            'stepKey' => 'time-scale-existing-records',
            'icon' => 'ri-funds-line',
            'title' => __('Time Scale'),
        ],
        'death_case' => [
            'stepKey' => 'death-case-existing-records',
            'icon' => 'ri-heart-pulse-line',
            'title' => __('Death Case'),
        ],
        'medical_reimbursement' => [
            'stepKey' => 'medical-reimbursement-existing-records',
            'icon' => 'ri-hospital-line',
            'title' => __('Medical Reimbursement'),
        ],
        'house_requisition' => [
            'stepKey' => 'house-requisition-existing-records',
            'icon' => 'ri-home-4-line',
            'title' => __('House Requisition'),
        ],
        default => [
            'stepKey' => 'disciplinary-existing-records',
            'icon' => 'ri-error-warning-line',
            'title' => __('Disciplinary Proceedings'),
        ],
    };

    $wireKey = $wireKey ?: ($meta['stepKey'].'-'.$count);
    $fieldGrid = 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3';
    $recordCardClass = 'rounded-lg border border-slate-200/80 bg-white p-3';
@endphp

@if($show)
    <div class="ad-accordion" wire:key="{{ $wireKey }}">
        <x-hrms.ad-accordion-step
            :step-key="$meta['stepKey']"
            :icon="$meta['icon']"
            :title="$meta['title']"
            mode="records"
            :provided="$count"
            :total="$count"
            :record-count="$count"
            :ready="true"
            :initial-open="false"
            :show-progress="true"
        >
            @if($count === 0)
                <div class="ad-empty-state">
                    <i class="ri-inbox-line ad-empty-icon"></i>
                    <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
                </div>
            @else
                <div class="flex items-center justify-between gap-3 mb-3">
                    <span class="ad-group-tab">
                        <span>{{ __('Records') }}</span>
                        <span class="n">{{ $count }}</span>
                    </span>
                </div>

                @switch($type)
                    @case('training')
                        <x-hrms.employee-training-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                        @break

                    @case('documents')
                        <x-hrms.employee-document-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                        @break

                    @case('posting')
                        <x-hrms.employee-posting-records
                            :employee="$employee"
                            :placement-steps="HrmsEmployeeViewData::placementSteps($employee)"
                            :placement-path="HrmsEmployeeViewData::placementPath($employee)"
                            :wing-label="HrmsEmployeeViewData::wingLabel($employee)"
                            :upper-hierarchy-path="HrmsEmployeeViewData::upperHierarchyPath($employee)"
                            :field-grid="$fieldGrid"
                            :show-placement-summary="false"
                        />
                        @break

                    @case('service_records')
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="service_records"
                            :always-show="true"
                            :show-hr-actions="false"
                        />
                        @break

                    @case('deputation')
                        <x-hrms.employee-deputation-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                        @break

                    @case('charges')
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="charges"
                            :always-show="true"
                            :show-service-records="false"
                        />
                        @break

                    @case('promotion')
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="promotion"
                            :always-show="true"
                            :show-service-records="false"
                        />
                        @break

                    @case('time_scale')
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="time_scale"
                            :always-show="true"
                            :show-service-records="false"
                        />
                        @break

                    @case('death_case')
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            section="death_case"
                            :always-show="true"
                            :show-service-records="false"
                        />
                        @break

                    @case('medical_reimbursement')
                        <x-hrms.employee-medical-reimbursement-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                        @break

                    @case('house_requisition')
                        <x-hrms.employee-house-requisition-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                        @break

                    @default
                        <x-hrms.employee-disciplinary-records
                            :employee="$employee"
                            :field-grid="$fieldGrid"
                            :card-class="$recordCardClass"
                        />
                @endswitch
            @endif
        </x-hrms.ad-accordion-step>
    </div>
@endif
