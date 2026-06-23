@props([
    'employee',
    'showServiceRecords' => true,
    'showHrActions' => true,
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    use App\Models\HrmsEmployeeTransfer;
    $postings = $employee->relationLoaded('postings') ? $employee->postings : $employee->postings()->get();
    $disciplinary = $employee->relationLoaded('disciplinaryActions') ? $employee->disciplinaryActions : $employee->disciplinaryActions()->get();
    $transfers = $employee->relationLoaded('transfers')
        ? $employee->transfers
        : $employee->transfers()->with(HrmsEmployeeTransfer::relationNames())->get();
    $appointmentPeriods = $employee->relationLoaded('appointmentPeriods')
        ? $employee->appointmentPeriods
        : $employee->appointmentPeriods()->with('employeeType')->get();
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

@if($showHrActions && ($disciplinary->isNotEmpty() || $transfers->isNotEmpty() || $appointmentPeriods->isNotEmpty()))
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
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Transfers') }}</h5>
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
                            <td class="px-4 py-2">{{ $row->fromPlacementSummary() }}</td>
                            <td class="px-4 py-2">{{ $row->toPlacementSummary() }}</td>
                            <td class="px-4 py-2">{{ $formatDate($row->effectiveDate) }}</td>
                            <td class="px-4 py-2">{{ ucfirst((string) $row->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($showHrActions && $appointmentPeriods->isNotEmpty())
    <div class="mb-0">
        <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Appointment periods') }}</h5>
        <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0 rounded-lg border border-slate-100">
            <table class="ti-custom-table ti-striped-table w-full mb-0 text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-start px-4 py-2">{{ __('Type') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Details') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Period') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Extension') }}</th>
                        <th class="text-start px-4 py-2">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($appointmentPeriods as $row)
                        <tr>
                            <td class="px-4 py-2">{{ $row->appointmentTypeLabel() }}</td>
                            <td class="px-4 py-2">{{ $row->positionAtDeparture ?: '—' }}</td>
                            <td class="px-4 py-2">{{ $formatDate($row->periodFrom) }} – {{ $formatDate($row->periodTo) }}</td>
                            <td class="px-4 py-2">
                                @if($row->extensionFrom)
                                    {{ $formatDate($row->extensionFrom) }} – {{ $formatDate($row->extensionTo) }}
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
