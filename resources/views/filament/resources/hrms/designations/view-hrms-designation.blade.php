@php
    /** @var \App\Models\HrmsDesignation $designation */
    $fieldGrid = 'hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5';
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="mb-4 pt-1"
            />

            <div class="grid grid-cols-12 gap-5">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Designation details') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <dl class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Designation name')" :value="$designation->name" />
                                <x-hrms.detail-field :label="__('Employment Type')" :value="$employmentTypes" />
                                <x-hrms.detail-field :label="__('Pay Scale Grade')" :value="$designation->payScaleGrade" />
                                <x-hrms.detail-field :label="__('Time Scale')" :value="$designation->allowsTimeScale ? __('Yes') : __('No')" />
                                @if($designation->allowsTimeScale)
                                    <x-hrms.detail-field :label="__('Time Scale BPS')" :value="$designation->timeScaleBps" />
                                    <x-hrms.detail-field :label="__('Date of Time Scale')">
                                        {{ $designation->timeScaleDate?->format('d-m-Y') ?? '—' }}
                                    </x-hrms.detail-field>
                                @endif
                                <x-hrms.detail-field :label="__('Status')">
                                    @if($designation->status === 'active')
                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                    @else
                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Inactive') }}</span>
                                    @endif
                                </x-hrms.detail-field>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
