@php
    use App\Support\HrmsOfficeScope;

    /** @var \App\Models\HrmsSanctionedStrength $strength */
    $allocations = $allocations ?? collect();
    $allocatedTotal = (int) ($allocatedTotal ?? 0);
    $sanctionedTotal = (int) ($strength->sanctioned ?? 0);
    $remainingSeats = max(0, $sanctionedTotal - $allocatedTotal);
    $overAllocated = $allocatedTotal > $sanctionedTotal;
    $requiresProject = (bool) ($requiresProject ?? false);
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-sanctioned-strength-view'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $hubUrl }}">{{ $sectionLabel }}</a></li>
                            @if (filled($typeLabel ?? null))
                                <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $typeLabel }}</a></li>
                            @endif
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </div>
            </div>

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">{{ __('Sanctioned Strength details') }}</div>
                        </div>
                        <div class="box-body">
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

                    <div class="box mt-4">
                        <div class="box-header flex flex-wrap items-center justify-between gap-3">
                            <div class="box-title">{{ __('Seat distribution') }}</div>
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
                        </div>
                        <div class="box-body">
                            @if ($allocations->isEmpty())
                                <div class="table-bordered overflow-auto relative min-h-[120px]">
                                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                            <tr>
                                                <th class="text-start">{{ __('Office type') }}</th>
                                                <th class="text-start">{{ __('Location') }}</th>
                                                <th class="text-start">{{ __('Seat allocation') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-8">
                                                    {{ __('No seat allocations recorded.') }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="table-bordered overflow-auto relative min-h-[120px]">
                                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                            <tr>
                                                <th class="text-start">{{ __('Office type') }}</th>
                                                <th class="text-start">{{ __('Location') }}</th>
                                                <th class="text-start">{{ __('Seat allocation') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($allocations as $allocation)
                                                @php
                                                    $scope = (string) ($allocation->officeScope ?? '');
                                                    $location = match (true) {
                                                        filled($allocation->orgSubOfficeId) => (string) ($allocation->orgSubOffice?->name
                                                            ?? __('Sub Office')),
                                                        filled($allocation->orgRegionalOfficeId) => (string) ($allocation->orgRegionalOffice?->name
                                                            ?? __('Regional Office')),
                                                        filled($allocation->orgHeadId) => (string) ($allocation->orgHead?->name
                                                            ?? __('Head Office')),
                                                        HrmsOfficeScope::isHeadOfficeLike($scope) => __('Head Office'),
                                                        default => '—',
                                                    };
                                                    if (
                                                        filled($allocation->orgSubOfficeId)
                                                        && filled($allocation->orgRegionalOffice?->name)
                                                    ) {
                                                        $location = $allocation->orgRegionalOffice->name.' — '.$location;
                                                    }
                                                @endphp
                                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                    <td class="text-start">
                                                        <span class="{{ HrmsOfficeScope::badgeClasses($scope) }}">
                                                            {{ HrmsOfficeScope::label($scope) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-start">{{ $location }}</td>
                                                    <td class="text-start">{{ number_format((int) $allocation->seats) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
