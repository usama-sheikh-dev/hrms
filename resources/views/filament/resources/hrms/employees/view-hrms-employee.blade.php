@php
    /** @var \App\Models\HrmsEmployee $employee */
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="mb-4 pt-1"
            >
                <x-slot name="actions">
                    <a href="{{ $listUrl }}" class="ti-btn ti-btn-secondary btn-wave">
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back to list') }}
                    </a>
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-5">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Basic Information') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 text-sm">
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Employee name') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->full_name ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Employee code') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->employeeCode ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Email') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->email ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Phone') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->phone ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('CNIC') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->cnic ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Date of birth') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->dateOfBirth?->format('M j, Y') ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Gender') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->gender ? ucfirst($employee->gender) : '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Status') }}</dt>
                                    <dd class="mt-1">
                                        @if($employee->isActive && $employee->status === 'active')
                                            <span class="badge bg-success/10 text-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary/10 text-secondary">Inactive</span>
                                        @endif
                                    </dd>
                                </div>
                                <div class="md:col-span-2">
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Address') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->address ?: '—' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>

                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Job Information') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 text-sm">
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Designation') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->designation?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Employment type') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->employeeType?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Joining date') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->joiningDate?->format('M j, Y') ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Role') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $roleLabel }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Reporting manager') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->manager?->full_name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Project') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->project?->projectName ?? '—' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>

                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Placement') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 text-sm">
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Head') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->orgHead?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Wing') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->orgWing?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Section') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->orgSection?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Section 1 (DD)') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->orgSubSection1?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Section 2 (AD)') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $employee->orgSubSection2?->name ?? '—' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
