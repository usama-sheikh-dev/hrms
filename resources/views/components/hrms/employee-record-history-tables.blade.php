@props([
    'employee',
    'showServiceRecords' => true,
    'showTrainingRecords' => true,
    'showHrActions' => true,
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $postings = $employee->relationLoaded('postings') ? $employee->postings : $employee->postings()->get();
    $training = $employee->relationLoaded('trainingRecords') ? $employee->trainingRecords : $employee->trainingRecords()->get();
    $disciplinary = $employee->relationLoaded('disciplinaryActions') ? $employee->disciplinaryActions : $employee->disciplinaryActions()->get();
    $transfers = $employee->relationLoaded('interTransfers') ? $employee->interTransfers : $employee->interTransfers()->with(['fromRegionalOffice', 'toRegionalOffice', 'fromDesignation', 'toDesignation'])->get();
    $deputations = $employee->relationLoaded('deputationPeriods') ? $employee->deputationPeriods : $employee->deputationPeriods()->get();
    $formatDate = fn ($date) => $date?->format('M j, Y') ?? '—';
@endphp

@if($showServiceRecords && $postings->isNotEmpty())
    <div class="mb-5">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Service records') }}</h4>
        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
            <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full mb-0">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-start px-4 py-3">{{ __('Sanctioned designation') }}</th>
                        <th class="text-start px-4 py-3">{{ __('Working as') }}</th>
                        <th class="text-start px-4 py-3">{{ __('From') }}</th>
                        <th class="text-start px-4 py-3">{{ __('To') }}</th>
                        <th class="text-start px-4 py-3">{{ __('Current') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($postings as $row)
                        <tr>
                            <td class="px-4 py-3">{{ $row->sanctionedDesignation ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $row->workingAsDesignation ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $formatDate($row->dateFrom) }}</td>
                            <td class="px-4 py-3">{{ $formatDate($row->dateTo) }}</td>
                            <td class="px-4 py-3">
                                @if($row->isCurrent)
                                    <span class="badge bg-success/10 text-success">{{ __('Yes') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($showTrainingRecords && $training->isNotEmpty())
    <div class="mb-5">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Training records') }}</h4>
        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
            <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full mb-0">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-start px-4 py-3">{{ __('Title') }}</th>
                        <th class="text-start px-4 py-3">{{ __('Provider') }}</th>
                        <th class="text-start px-4 py-3">{{ __('Period') }}</th>
                        <th class="text-start px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($training as $row)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $row->title }}</td>
                            <td class="px-4 py-3">{{ $row->provider ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $formatDate($row->startDate) }} – {{ $formatDate($row->endDate) }}</td>
                            <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', (string) $row->status)) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($showHrActions && ($disciplinary->isNotEmpty() || $transfers->isNotEmpty() || $deputations->isNotEmpty()))
    <div class="mb-2">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('HR actions history') }}</h4>
    </div>
@endif

@if($showHrActions && $disciplinary->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Disciplinary actions') }}</h5>
        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
            <table class="ti-custom-table ti-striped-table w-full mb-0 text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-start px-4 py-2">{{ __('Type') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Action date') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Severity') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($disciplinary as $row)
                        <tr>
                            <td class="px-4 py-2">{{ ucfirst(str_replace('_', ' ', $row->actionType)) }}</td>
                            <td class="px-4 py-2">{{ $formatDate($row->actionDate) }}</td>
                            <td class="px-4 py-2">{{ $row->severity ?: '—' }}</td>
                            <td class="px-4 py-2">{{ ucfirst((string) $row->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($showHrActions && $transfers->isNotEmpty())
    <div class="mb-5">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Inter-transfers') }}</h5>
        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
            <table class="ti-custom-table ti-striped-table w-full mb-0 text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-start px-4 py-2">{{ __('From') }}</th>
                        <th class="text-start px-4 py-2">{{ __('To') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Effective') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transfers as $row)
                        <tr>
                            <td class="px-4 py-2">{{ $row->fromRegionalOffice?->name ?? '—' }} / {{ $row->fromDesignation?->name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $row->toRegionalOffice?->name ?? '—' }} / {{ $row->toDesignation?->name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $formatDate($row->effectiveDate) }}</td>
                            <td class="px-4 py-2">{{ ucfirst((string) $row->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($showHrActions && $deputations->isNotEmpty())
    <div class="mb-0">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Deputation periods') }}</h5>
        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
            <table class="ti-custom-table ti-striped-table w-full mb-0 text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-start px-4 py-2">{{ __('Position at departure') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Initial period') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Extended period') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deputations as $row)
                        <tr>
                            <td class="px-4 py-2">{{ $row->positionAtDeparture ?: '—' }}</td>
                            <td class="px-4 py-2">{{ $formatDate($row->initialPeriodFrom) }} – {{ $formatDate($row->initialPeriodTo) }}</td>
                            <td class="px-4 py-2">
                                @if($row->extendedPeriodFrom)
                                    {{ $formatDate($row->extendedPeriodFrom) }} – {{ $formatDate($row->extendedPeriodTo) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-2">{{ ucfirst((string) $row->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
