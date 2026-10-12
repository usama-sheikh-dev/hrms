@php
    // Do not loadMissing view relations here — this partial re-renders on every Livewire
    // request and that eager-load made the page blank/blur while remorphing.
    $panelsOnly = $panelsOnly ?? false;
    $employeeTypeId = $this->record->employeeTypeId ?? null;
    $isRegularEmployee = \App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm::isRegularEmploymentType(
        $employeeTypeId
    );
    $extensionEligible = \App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm::isExtensionEligibleEmploymentType(
        $employeeTypeId
    );
    $modules = [
        [
            'key' => 'posting',
            'title' => __('Posting/Transfer Details'),
            'icon' => 'ri-building-line',
        ],
        [
            'key' => 'service_records',
            'title' => __('Service Records'),
            'icon' => 'ri-file-list-3-line',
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
        // Insert Deputation just after Posting/Transfer Details.
        array_splice($modules, 1, 0, [[
            'key' => 'deputation',
            'title' => __('Deputation Out'),
            'icon' => 'ri-exchange-line',
        ]]);
    }

    if ($extensionEligible) {
        // Insert Extension after Service Records (index shifts if Deputation was inserted).
        $serviceIndex = null;
        foreach ($modules as $index => $module) {
            if (($module['key'] ?? null) === 'service_records') {
                $serviceIndex = $index;
                break;
            }
        }
        $insertAt = $serviceIndex === null ? count($modules) : $serviceIndex + 1;
        array_splice($modules, $insertAt, 0, [[
            'key' => 'extension',
            'title' => __('Extension'),
            'icon' => 'ri-calendar-schedule-line',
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
<div class="ad-accordion hrms-employee-edit-modules">
@endif
    @php
        $focusedEmployeeModule = $this->focusedEmployeeModule ?? null;
    @endphp
    @foreach($modules as $module)
        @php
            $moduleKey = $module['key'];
            $isReady = (bool) ($this->readyModules[$moduleKey] ?? false);
            $moduleEpoch = (int) ($this->moduleReloadEpoch[$moduleKey] ?? 0);
            $isFocused = $focusedEmployeeModule === $moduleKey;
        @endphp
        <x-hrms.ad-accordion-step
            :step-key="$moduleKey"
            :icon="$module['icon']"
            :title="$module['title']"
            mode="form"
            :show-progress="false"
            lazy-method="ensureModuleFormReady"
            :ready="$isReady"
            :reload-on-open="true"
            :close-others="true"
        >
            {{-- Only the focused module mounts — avoids stacking forms that block later Livewire calls. --}}
            <div
                class="hrms-ref-form-user-mgmt-layout space-y-3"
                wire:key="hrms-module-body-{{ $moduleKey }}-{{ $isReady ? 'ready' : 'pending' }}-e{{ $moduleEpoch }}-f{{ $isFocused ? '1' : '0' }}"
            >
                @if($isReady && $isFocused)
                    @include('filament.resources.hrms.employees.partials.employee-edit-module-form', [
                        'moduleKey' => $moduleKey,
                        'moduleEpoch' => $moduleEpoch,
                    ])
                @endif
            </div>
        </x-hrms.ad-accordion-step>
    @endforeach
@if(! $panelsOnly)
</div>
@endif
