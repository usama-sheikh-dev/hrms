@php
    /** @var \App\Models\HrmsEmployee $employee */
    $employee = $this->getRecord();
    $employee->loadMissing(\App\Support\HrmsEmployeeViewData::relations());

    $modules = [
        [
            'key' => 'posting',
            'title' => __('Posting Details'),
            'icon' => 'ri-building-line',
            'section' => 'posting',
        ],
        [
            'key' => 'service_records',
            'title' => __('Service Records'),
            'icon' => 'ri-file-list-3-line',
            'section' => 'service_records',
        ],
        [
            'key' => 'extension',
            'title' => __('Extension'),
            'icon' => 'ri-calendar-schedule-line',
            'section' => 'extension',
        ],
        [
            'key' => 'transfer',
            'title' => __('Transfer'),
            'icon' => 'ri-arrow-left-right-line',
            'section' => 'transfer',
        ],
        [
            'key' => 'death_case',
            'title' => __('Death Case'),
            'icon' => 'ri-heart-pulse-line',
            'section' => 'death_case',
        ],
        [
            'key' => 'disciplinary',
            'title' => __('Disciplinary Proceedings'),
            'icon' => 'ri-error-warning-line',
            'section' => 'disciplinary',
        ],
        [
            'key' => 'deputation',
            'title' => __('Deputation'),
            'icon' => 'ri-exchange-line',
            'section' => 'deputation',
        ],
        [
            'key' => 'education',
            'title' => __('Education'),
            'icon' => 'ri-book-open-line',
            'section' => null,
        ],
        [
            'key' => 'education_training',
            'title' => __('Training'),
            'icon' => 'ri-graduation-cap-line',
            'section' => null,
        ],
        [
            'key' => 'documents',
            'title' => __('Documents'),
            'icon' => 'ri-folder-user-line',
            'section' => null,
        ],
        [
            'key' => 'house_requisition',
            'title' => __('House Requisition'),
            'icon' => 'ri-home-4-line',
            'section' => 'house_requisition',
        ],
        [
            'key' => 'medical_reimbursement',
            'title' => __('Medical Reimbursement'),
            'icon' => 'ri-hospital-line',
            'section' => 'medical_reimbursement',
        ],
    ];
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

                @if(filled($module['section']))
                    <div class="pt-4 border-t border-slate-100">
                        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Existing records') }}</h4>
                        <x-hrms.employee-record-history-tables
                            :employee="$employee"
                            :section="$module['section']"
                            :always-show="true"
                            :show-service-records="$module['section'] === 'service_records'"
                            :show-hr-actions="$module['section'] !== 'service_records'"
                        />
                    </div>
                @elseif($module['key'] === 'education')
                    <div class="pt-4 border-t border-slate-100">
                        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Existing records') }}</h4>
                        @if($employee->educations->isNotEmpty())
                            <div class="space-y-2">
                                @foreach($employee->educations as $education)
                                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/50 p-3">
                                        <dl class="hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3">
                                            <x-hrms.detail-field :label="__('Highest Qualification')" :value="$education->qualification?->name" />
                                            <x-hrms.detail-field :label="__('Name of Degree')" :value="$education->degreeName" />
                                            <x-hrms.detail-field :label="__('Specialization')" :value="$education->specialization" />
                                            <x-hrms.detail-field :label="__('Technical Qualification / Courses')" :value="$education->technicalQualification" col-span="2" />
                                        </dl>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-500 mb-0">{{ __('No education records.') }}</p>
                        @endif
                    </div>
                @elseif($module['key'] === 'education_training')
                    <div class="pt-4 border-t border-slate-100">
                        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Existing records') }}</h4>
                        @if($employee->trainings->isNotEmpty())
                            <div class="space-y-2">
                                @foreach($employee->trainings as $training)
                                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/50 p-3">
                                        <dl class="hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3">
                                            <x-hrms.detail-field :label="__('Title')" :value="$training->title" />
                                            <x-hrms.detail-field :label="__('Local / Foreign')" :value="$training->locationTypeLabel()" />
                                            <x-hrms.detail-field :label="__('Organized by')" :value="$training->organizedBy" />
                                            <x-hrms.detail-field :label="__('Country / City')" :value="$training->countryCity" />
                                            <x-hrms.detail-field :label="__('From')" :value="$training->dateFrom?->format('d-m-Y')" />
                                            <x-hrms.detail-field :label="__('To')" :value="$training->dateTo?->format('d-m-Y')" />
                                        </dl>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-500 mb-0">{{ __('No trainings recorded.') }}</p>
                        @endif
                    </div>
                @elseif($module['key'] === 'documents')
                    <div class="pt-4 border-t border-slate-100">
                        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Existing records') }}</h4>
                        @if($employee->documents->isNotEmpty())
                            <div class="space-y-2">
                                @foreach($employee->documents as $doc)
                                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/50 p-3">
                                        <dl class="hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3">
                                            <x-hrms.detail-field :label="__('Document type')" :value="$doc->documentType" />
                                            <x-hrms.detail-field :label="__('File name')" :value="$doc->fileName" />
                                            <x-hrms.detail-field :label="__('Uploaded')" :value="$doc->createdAt?->format('d-m-Y')" />
                                        </dl>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-500 mb-0">{{ __('No documents uploaded.') }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </x-hrms.collapsible-section>
    @endforeach
</div>
