@php
    // Do not loadMissing view relations here — this partial re-renders on every Livewire
    // request and that eager-load made the page blank/blur while remorphing.
    $panelsOnly = $panelsOnly ?? false;
    $isRegularEmployee = \App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm::isRegularEmploymentType(
        $this->record->employeeTypeId ?? null
    );
    $modules = [
        [
            'key' => 'posting',
            'title' => __('Posting Details'),
            'icon' => 'ri-building-line',
        ],
        [
            'key' => 'service_records',
            'title' => __('Service Records'),
            'icon' => 'ri-file-list-3-line',
        ],
        [
            'key' => 'extension',
            'title' => __('Extension'),
            'icon' => 'ri-calendar-schedule-line',
        ],
        [
            'key' => 'transfer',
            'title' => __('Transfer'),
            'icon' => 'ri-arrow-left-right-line',
        ],
        [
            'key' => 'death_case',
            'title' => __('Death Case'),
            'icon' => 'ri-heart-pulse-line',
        ],
        [
            'key' => 'disciplinary',
            'title' => __('Disciplinary Proceedings'),
            'icon' => 'ri-error-warning-line',
        ],
        [
            'key' => 'education',
            'title' => __('Education'),
            'icon' => 'ri-book-open-line',
        ],
        [
            'key' => 'education_training',
            'title' => __('Training'),
            'icon' => 'ri-graduation-cap-line',
        ],
        [
            'key' => 'documents',
            'title' => __('Documents'),
            'icon' => 'ri-folder-user-line',
        ],
    ];

    if ($isRegularEmployee) {
        // Insert Deputation after Disciplinary to keep the same visual order as before.
        array_splice($modules, 6, 0, [[
            'key' => 'deputation',
            'title' => __('Deputation'),
            'icon' => 'ri-exchange-line',
        ]]);
    }

    if (\App\Support\HrmsAdPortalAccess::canManageHouseRequisition()) {
        $modules[] = [
            'key' => 'house_requisition',
            'title' => __('House Requisition'),
            'icon' => 'ri-home-4-line',
        ];
    }

    if (\App\Support\HrmsAdPortalAccess::canManageMedicalReimbursement()) {
        $modules[] = [
            'key' => 'medical_reimbursement',
            'title' => __('Medical Reimbursement'),
            'icon' => 'ri-hospital-line',
        ];
    }
@endphp

@if(! $panelsOnly)
<div class="grid grid-cols-12 gap-2 hrms-employee-edit-modules hrms-employee-panels">
@endif
    @foreach($modules as $module)
        @php
            $moduleKey = $module['key'];
            $isReady = (bool) ($this->readyModules[$moduleKey] ?? false);
        @endphp
        <div class="hrms-emp-panel-slot" style="margin-bottom: 1rem !important;">
            <x-hrms.collapsible-section
                :title="$module['title']"
                :icon="$module['icon']"
                :key="$moduleKey"
                :open="false"
                :lazyModule="true"
            >
                <div
                    class="hrms-ref-form-user-mgmt-layout space-y-3"
                    wire:key="hrms-module-body-{{ $moduleKey }}-{{ $isReady ? 'ready' : 'pending' }}-{{ ($this->focusedEmployeeModule ?? '') === $moduleKey ? 'focus' : 'idle' }}"
                >
                    @if($isReady && ($this->focusedEmployeeModule ?? null) === $moduleKey)
                        @include('filament.resources.hrms.employees.partials.employee-edit-module-form', [
                            'moduleKey' => $moduleKey,
                        ])
                    @elseif($isReady)
                        <div class="flex items-center gap-2 py-3 text-sm text-slate-500">
                            <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                            <span>{{ __('Opening form…') }}</span>
                        </div>
                    @else
                        <div class="flex items-center gap-2 py-3 text-sm text-slate-500">
                            <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                            <span>{{ __('Loading form…') }}</span>
                        </div>
                    @endif
                </div>
            </x-hrms.collapsible-section>
        </div>
    @endforeach
@if(! $panelsOnly)
</div>
@endif
