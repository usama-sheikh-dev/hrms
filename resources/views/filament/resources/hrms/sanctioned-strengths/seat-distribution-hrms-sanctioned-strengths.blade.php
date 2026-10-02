{{-- Dedicated Seat distribution matrix page (same matrix as former list section). --}}
@php
    use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;

    $isContractType = (bool) ($isContractType ?? false);
    $hasActiveFilters = (bool) ($hasActiveFilters ?? false);

    $statusOptions = [
        ['id' => 'all', 'name' => 'All Status'],
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];
    $payScaleFilterOptions = $payScaleFilterOptions ?? [];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-sanctioned-strength-seat-distribution'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item">
                                <a href="{{ $hubUrl ?? HrmsSanctionedStrengthResource::getUrl('index') }}">{{ $breadcrumbLabel }}</a>
                            </li>
                            @if (filled($filteredTypeLabel ?? null))
                                <li class="breadcrumb-item">
                                    <a href="{{ $listUrl }}">{{ $filteredTypeLabel }}</a>
                                </li>
                            @endif
                            <li class="breadcrumb-item active" aria-current="page">{{ __('Seat distribution') }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a
                        href="{{ $listUrl }}"
                        class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light"
                    >
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back to list') }}
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                @if ($isContractType)
                                    <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                        <x-reusable-dropdown
                                            :options="$projectFilterOptions ?? []"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="projectFilter"
                                            :initialValue="$this->projectFilter"
                                            placeholder="All projects"
                                            searchPlaceholder="Search project..."
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$payScaleFilterOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="payScaleFilter"
                                        :initialValue="$this->payScaleFilter"
                                        placeholder="All Pay Scales"
                                        searchPlaceholder="Search pay scale..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$statusOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="statusFilter"
                                        :initialValue="$this->statusFilter"
                                        placeholder="All Status"
                                        searchPlaceholder="Search status..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="Reset all filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="box-body">
                            @include('filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-matrix', [
                                'matrix' => $seatDistributionMatrix ?? [],
                            ])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
