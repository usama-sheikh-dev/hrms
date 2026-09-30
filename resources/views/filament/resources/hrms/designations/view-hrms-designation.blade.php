@php
    /** @var \App\Models\HrmsDesignation $designation */
@endphp

{{-- Match registration_sys view pages: Home crumb, Edit/Back, stacked box sections, label/p fields --}}
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">{{ __('Designation details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Designation name')" :value="$designation->name" />
                                <x-hrms.detail-field :label="__('Employment Type')" :value="$employmentTypes" />
                                <x-hrms.detail-field :label="__('Pay Scale Grade')" :value="$designation->payScaleLabel()" />
                                @if ($showTimeScale ?? true)
                                    <x-hrms.detail-field :label="__('Time Scale')" :value="$designation->allowsTimeScale ? __('Yes') : __('No')" />
                                    @if($designation->allowsTimeScale)
                                        <x-hrms.detail-field :label="__('Time Scale BPS')" :value="$designation->timeScaleBps" />
                                        <x-hrms.detail-field :label="__('Date of Time Scale')">
                                            {{ $designation->timeScaleDate?->format('d-m-Y') ?? '—' }}
                                        </x-hrms.detail-field>
                                    @endif
                                @endif
                                <x-hrms.detail-field :label="__('Status')">
                                    @if($designation->status === 'active')
                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                    @else
                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                    @endif
                                </x-hrms.detail-field>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
