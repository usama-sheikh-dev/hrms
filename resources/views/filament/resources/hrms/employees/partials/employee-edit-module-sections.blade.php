@php
    /** @var \App\Models\HrmsEmployee $employee */
    $employee = $this->getRecord();
    $employee->loadMissing(\App\Support\HrmsEmployeeViewData::relations());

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
            'key' => 'deputation',
            'title' => __('Deputation'),
            'icon' => 'ri-exchange-line',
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

<div class="grid grid-cols-12 gap-2 hrms-employee-edit-modules hrms-employee-panels">
    @foreach($modules as $module)
        <x-hrms.collapsible-section
            :title="$module['title']"
            :icon="$module['icon']"
            :open="false"
        >
            <div class="hrms-ref-form-user-mgmt-layout space-y-3">
                @include('filament.resources.hrms.employees.partials.employee-edit-module-form', [
                    'moduleKey' => $module['key'],
                ])
            </div>
        </x-hrms.collapsible-section>
    @endforeach
</div>
