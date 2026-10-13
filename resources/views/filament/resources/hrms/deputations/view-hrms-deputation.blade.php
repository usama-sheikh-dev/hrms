@php
    /** @var \App\Models\HrmsDeputationOut $deputationOut */
    $employee = $deputationOut->employee;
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
    $yearsLabel = static function ($years): ?string {
        if (! filled($years) && $years !== 0 && $years !== '0') {
            return null;
        }
        $n = (int) $years;
        if ($n <= 0) {
            return null;
        }

        return $n === 1 ? __('1 Year') : __(':count Years', ['count' => $n]);
    };
    $status = (string) ($deputationOut->status ?? '');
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
                            <div class="box-title">{{ __('Deputation Out details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Borrowing department')" :value="$deputationOut->borrowingDepartment" />
                                <x-hrms.detail-field :label="__('Pay scale')" :value="$deputationOut->payScale" />
                                <x-hrms.detail-field :label="__('Designation')" :value="$deputationOut->designation" />
                                <x-hrms.detail-field :label="__('Deputation Out Period')" :value="$yearsLabel($deputationOut->deputationPeriodYears)" />
                                <x-hrms.detail-field :label="__('Start Date')" :value="$formatDate($deputationOut->startDate)" />
                                <x-hrms.detail-field :label="__('End Date')" :value="$formatDate($deputationOut->endDate)" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
