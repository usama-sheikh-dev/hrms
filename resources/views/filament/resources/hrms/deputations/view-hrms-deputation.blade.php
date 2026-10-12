@php
    /** @var \App\Models\HrmsDeputation $deputation */
    $employee = $deputation->employee;
    $employeeName = $employee?->full_name ?? '';
    $formatDate = static function (mixed $date): ?string {
        if ($date instanceof \Carbon\CarbonInterface) {
            return $date->format('d-m-Y');
        }
        if (! filled($date)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse((string) $date)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $date;
        }
    };
    $yesNoLabel = static fn (?string $value): ?string => match ($value) {
        'yes' => __('Yes'),
        'no' => __('No'),
        default => filled($value) ? $value : null,
    };
    $yearsLabel = static function ($years): ?string {
        if (! filled($years) && $years !== 0 && $years !== '0') {
            return null;
        }
        $n = (int) $years;
        if ($n <= 0) {
            return null;
        }

        return $n === 1 ? __('1 year') : __(':count years', ['count' => $n]);
    };
    $status = (string) ($deputation->status ?? '');
    $statusBadgeClass = match ($status) {
        'active' => 'badge bg-success/10 text-success',
        'extended' => 'badge bg-warning/10 text-warning',
        'completed' => 'badge bg-slate-200 text-slate-700',
        'cancelled' => 'badge bg-danger/10 text-danger',
        default => 'badge bg-secondary/10 text-secondary',
    };
@endphp

<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('View') }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </div>
            </div>

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box mt-0">
                        <div class="box-header">
                            <div class="box-title">{{ __('Employee') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Name')" :value="$employeeName !== '' ? $employeeName : null" />
                                <x-hrms.detail-field :label="__('Employee code')" :value="$employee?->employeeCode" />
                                <x-hrms.detail-field :label="__('Designation')" :value="$employee?->designation?->name" />
                                <x-hrms.detail-field :label="__('Status')">
                                    <span class="{{ $statusBadgeClass }}">{{ filled($status) ? ucfirst($status) : '—' }}</span>
                                </x-hrms.detail-field>
                            </div>
                        </div>
                    </div>

                    <div class="box mt-0">
                        <div class="box-header">
                            <div class="box-title">{{ __('Deputation details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Parent Office')" :value="$deputation->parentOffice" />
                                <x-hrms.detail-field :label="__('Borrowing department')" :value="$deputation->borrowingDepartment" />
                                <x-hrms.detail-field :label="__('Designation in parent office')" :value="$deputation->parentOfficeDesignation" />
                                <x-hrms.detail-field :label="__('Pay scale in parent office')" :value="$deputation->parentOfficePayScale" />
                                <x-hrms.detail-field :label="__('Occupational Group & CTP (If any)')" :value="$deputation->occupationalGroupCtp" />
                                <x-hrms.detail-field :label="__('Date of Entry into Government Service')" :value="$formatDate($deputation->dateOfEntryIntoGovtService)" />
                                <x-hrms.detail-field :label="__('Date of Superannuation / Retirement')" :value="$formatDate($deputation->dateOfSuperannuation)" />
                                <x-hrms.detail-field :label="__('Initial deputation period (in years)')" :value="$yearsLabel($deputation->initialDeputationPeriodYears)" />
                                <x-hrms.detail-field :label="__('Date of deputation')" :value="$formatDate($deputation->dateOfJoiningInNavttc)" />
                                <x-hrms.detail-field :label="__('Date of Completion of deputation period')" :value="$formatDate($deputation->dateOfCompletionOfDeputation)" />
                                <x-hrms.detail-field :label="__('Deputation against the post of')" :value="$deputation->deputationAgainstDesignation?->name" />
                                <x-hrms.detail-field :label="__('Pay Scale in NAVTTC')" :value="$deputation->payScaleInNavttc" />
                                <x-hrms.detail-field :label="__('Whether it is first time posting in NAVTTC?')" :value="$yesNoLabel(is_string($deputation->firstTimePostingInNavttc) ? $deputation->firstTimePostingInNavttc : null)" />
                                @if ($deputation->firstTimePostingInNavttc === 'no')
                                    <x-hrms.detail-field :label="__('If No (Term: 2nd, 3rd..)')" :value="$deputation->deputationTermNumber" />
                                    <x-hrms.detail-field :label="__('File No.')" :value="$deputation->deputationFileNo" />
                                @endif
                                <x-hrms.detail-field :label="__('Extension for further period of')" :value="$yearsLabel($deputation->extensionFurtherPeriodYears)" />
                                <x-hrms.detail-field :label="__('Extended with effect from')" :value="$formatDate($deputation->extendedWithEffectFrom)" />
                                <x-hrms.detail-field :label="__('Date of Expiry of deputation period')" :value="$formatDate($deputation->dateOfExpiryOfDeputation)" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
