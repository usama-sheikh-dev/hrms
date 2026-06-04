@php
    /** @var \App\Models\HrmsDesignation $designation */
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
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Designation') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $designation->name ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Level') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $designation->level ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Role') }}</dt>
                                    <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $roleLabel }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">{{ __('Status') }}</dt>
                                    <dd class="mt-1">
                                        @if($designation->status === 'active')
                                            <span class="badge bg-success/10 text-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary/10 text-secondary">Inactive</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>

                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Organogram mapping') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            @if(filled($placementPath))
                                <p class="text-xs font-semibold text-slate-500 mb-2">{{ __('Organogram path') }}</p>
                                <p class="text-sm font-medium text-slate-800 mb-4">{{ $placementPath }}</p>
                            @endif
                            @if(count($mappingSteps) > 0)
                                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-4 text-sm">
                                    @foreach($mappingSteps as $step)
                                        <div>
                                            <dt class="text-xs font-semibold text-slate-500">{{ $step['label'] }}</dt>
                                            <dd class="mt-1 font-medium text-slate-800">{{ $step['value'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @else
                                <p class="text-sm text-slate-500 mb-0">{{ __('No organogram mapping recorded for this designation.') }}</p>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
