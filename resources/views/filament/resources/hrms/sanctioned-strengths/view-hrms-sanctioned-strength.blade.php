@php
    /** @var \App\Models\HrmsSanctionedStrength $strength */
    $allocatedTotal = (int) ($allocatedTotal ?? 0);
    $sanctionedTotal = (int) ($strength->sanctioned ?? 0);
    $remainingSeats = max(0, $sanctionedTotal - $allocatedTotal);
    $overAllocated = $allocatedTotal > $sanctionedTotal;
    $requiresProject = (bool) ($requiresProject ?? false);
@endphp

{{-- Same shell + record header as Employee / Leave / Organization view pages --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-sanctioned-strength-view'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page hrms-employee-record-top px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$hubUrl"
                :parent-label="$typeLabel ?? null"
                :parent-url="filled($typeLabel ?? null) ? ($listUrl ?? null) : null"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            @include('filament.resources.hrms.sanctioned-strengths.partials.sanctioned-strength-record-header', [
                'strength' => $strength,
                'typeLabel' => $typeLabel ?? null,
                'allocatedTotal' => $allocatedTotal,
                'requiresProject' => $requiresProject,
                'recordLabel' => __('Sanctioned Strength record'),
            ])

            <div class="grid grid-cols-12 gap-x-6 mt-4">
                <div class="col-span-12">
                    <div class="box !mb-0">
                        <div class="box-body">
                            <x-record-section-head icon="ri-file-list-3-line" :title="__('Sanctioned Strength details')" />
                            <div class="grid grid-cols-12 gap-4">
                                @if ($requiresProject)
                                    <x-hrms.detail-field :label="__('Project')" :value="$strength->project?->name" />
                                @endif

                                <x-hrms.detail-field :label="__('Designation')" :value="$strength->designation?->name" />
                                <x-hrms.detail-field :label="__('Pay scale')" :value="$strength->designation?->payScaleLabel()" />
                                <x-hrms.detail-field :label="__('Sanctioned')" :value="number_format($sanctionedTotal)" />
                                <x-hrms.detail-field :label="__('Employment type')" :value="$typeLabel ?? $strength->employeeType?->name" />

                                <x-hrms.detail-field :label="__('Status')">
                                    @if ($strength->status === 'active')
                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                    @else
                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                    @endif
                                </x-hrms.detail-field>

                                <x-hrms.detail-field
                                    :label="__('Remarks')"
                                    :value="$strength->remarks"
                                    :colSpan="2"
                                    :empty="__('—')"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="box !mb-0 mt-4">
                        <div class="box-body">
                            <x-record-section-head icon="ri-pie-chart-line" :title="__('Seat distribution')">
                                <x-slot name="actions">
                                    <div
                                        class="shrink-0 rounded-lg border border-defaultborder dark:border-white/10 bg-gray-50/80 dark:bg-black/10 px-3 py-2"
                                        role="status"
                                    >
                                        <div class="flex items-stretch divide-x divide-defaultborder dark:divide-white/10">
                                            <div class="px-3 first:pl-1 last:pr-1 text-center min-w-[4.5rem]">
                                                <div class="text-[0.65rem] uppercase tracking-wide text-muted leading-none mb-1">{{ __('Allocated') }}</div>
                                                <div @class([
                                                    'text-base font-semibold leading-none tabular-nums',
                                                    'text-danger' => $overAllocated,
                                                    'text-defaulttextcolor' => ! $overAllocated,
                                                ])>{{ $allocatedTotal }}</div>
                                            </div>
                                            <div class="px-3 first:pl-1 last:pr-1 text-center min-w-[4.5rem]">
                                                <div class="text-[0.65rem] uppercase tracking-wide text-muted leading-none mb-1">{{ __('Sanctioned') }}</div>
                                                <div class="text-base font-semibold leading-none tabular-nums text-defaulttextcolor">{{ $sanctionedTotal }}</div>
                                            </div>
                                            <div class="px-3 first:pl-1 last:pr-1 text-center min-w-[4.5rem]">
                                                <div class="text-[0.65rem] uppercase tracking-wide text-muted leading-none mb-1">
                                                    {{ $overAllocated ? __('Over by') : __('Remaining') }}
                                                </div>
                                                <div @class([
                                                    'text-base font-semibold leading-none tabular-nums',
                                                    'text-danger' => $overAllocated,
                                                    'text-success' => ! $overAllocated && $remainingSeats > 0,
                                                    'text-defaulttextcolor' => ! $overAllocated && $remainingSeats === 0,
                                                ])>
                                                    {{ $overAllocated ? ($allocatedTotal - $sanctionedTotal) : $remainingSeats }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </x-slot>
                            </x-record-section-head>
                            @include('filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-matrix', [
                                'matrix' => $seatDistributionMatrix ?? [],
                                'showTotals' => false,
                            ])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')

    {{-- Styles last so a leading <style> cannot steal wire:id from the Livewire root. --}}
    @include('partials.record-detail-styles')
    <style>
        .hrms-sanctioned-strength-view .ir-record-page .box {
            margin-bottom: 0 !important;
        }
        .hrms-sanctioned-strength-view .ir-record-page .box-body {
            padding-block: 1rem !important;
        }
        .hrms-sanctioned-strength-view .ir-record-page .hrms-detail-field__value {
            margin-top: 0.25rem !important;
        }
    </style>
</div>
