{{-- Sanctioned Strength seat-distribution matrix (Post �— offices), sheet-style. --}}
@props([
    'matrix' => [],
    'emptyMessage' => null,
    'showTotals' => true,
])

@php
    use App\Support\HrmsSanctionedStrengthAllocationMatrix;

    $groups = $matrix['groups'] ?? [];
    $leaves = $matrix['leaves'] ?? [];
    $rows = $matrix['rows'] ?? [];
    $columnTotals = $matrix['columnTotals'] ?? [];
    $grandTotal = (int) ($matrix['grandTotal'] ?? 0);
    $emptyMessage = $emptyMessage ?? __('No seat allocations recorded.');
    $leafCount = count($leaves);
    $showTotals = (bool) $showTotals;
@endphp

{{-- Scoped borders: theme .table-bordered divide-x skips first-cell left + thead row separators. --}}
<style>
    table.hrms-ss-alloc-matrix {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        border: 0 !important;
    }
    table.hrms-ss-alloc-matrix th,
    table.hrms-ss-alloc-matrix td {
        border-style: solid !important;
        border-color: rgb(229 231 235) !important;
        border-width: 0 1px 1px 0 !important;
        vertical-align: middle;
    }
    table.hrms-ss-alloc-matrix > thead > tr > *:first-child,
    table.hrms-ss-alloc-matrix > tbody > tr > *:first-child {
        border-left-width: 1px !important;
    }
    table.hrms-ss-alloc-matrix > thead > tr:first-child > * {
        border-top-width: 1px !important;
    }
    table.hrms-ss-alloc-matrix > thead > tr > :not([hidden]) ~ :not([hidden]),
    table.hrms-ss-alloc-matrix > tbody > tr > :not([hidden]) ~ :not([hidden]) {
        border-left-width: 0 !important;
        border-left-style: none !important;
    }
    html.dark table.hrms-ss-alloc-matrix th,
    html.dark table.hrms-ss-alloc-matrix td,
    html.fi.dark table.hrms-ss-alloc-matrix th,
    html.fi.dark table.hrms-ss-alloc-matrix td {
        border-color: rgb(255 255 255 / 0.1) !important;
    }

    /* Theme .ti-custom-table th is text-start — keep Post left; center all other headers */
    table.hrms-ss-alloc-matrix > thead > tr > th {
        text-align: center !important;
    }
    table.hrms-ss-alloc-matrix > thead > tr:first-child > th:first-child {
        text-align: start !important;
    }

    /* Pay Scale column values centered (theme td defaults to start) */
    table.hrms-ss-alloc-matrix > tbody > tr > td:nth-child(2) {
        text-align: center !important;
    }
</style>

<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-ss-alloc-matrix">
        <thead class="bg-light dark:bg-bodybg">
            <tr>
                <th class="text-start align-middle whitespace-nowrap" rowspan="2">{{ __('Post') }}</th>
                <th class="text-center align-middle whitespace-nowrap" rowspan="2">{{ __('Pay Scale') }}</th>
                @foreach ($groups as $group)
                    @if (($group['children'] ?? []) === [])
                        <th
                            class="text-center align-middle whitespace-nowrap"
                            rowspan="{{ (int) ($group['rowspan'] ?? 2) }}"
                            colspan="{{ (int) ($group['colspan'] ?? 1) }}"
                        >
                            {{ $group['label'] }}
                        </th>
                    @else
                        <th
                            class="text-center align-middle whitespace-nowrap"
                            colspan="{{ (int) ($group['colspan'] ?? count($group['children'])) }}"
                        >
                            {{ $group['label'] }}
                        </th>
                    @endif
                @endforeach
            </tr>
            <tr>
                @foreach ($groups as $group)
                    @foreach ($group['children'] ?? [] as $child)
                        <th class="text-center align-middle whitespace-nowrap">{{ $child['label'] }}</th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <td class="text-start whitespace-nowrap">{{ $row['postName'] ?? '—' }}</td>
                    <td class="text-center whitespace-nowrap">{{ $row['bps'] ?? '—' }}</td>
                    @foreach ($leaves as $leaf)
                        @php
                            $key = $leaf['key'];
                            $value = $row['cells'][$key] ?? null;
                        @endphp
                        <td class="text-center tabular-nums">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell($value !== null ? (int) $value : null) }}</td>
                    @endforeach
                    <td class="text-center font-semibold tabular-nums">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell((int) ($row['total'] ?? 0) ?: null) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 2 + $leafCount + 1 }}" class="text-center text-muted py-8">
                        {{ $emptyMessage }}
                    </td>
                </tr>
            @endforelse

            @if ($showTotals && $rows !== [])
                <tr class="bg-light/60 dark:bg-bodybg/40 font-semibold">
                    <td class="text-start" colspan="2">{{ __('Total') }}</td>
                    @foreach ($leaves as $leaf)
                        @php
                            $sum = (int) ($columnTotals[$leaf['key']] ?? 0);
                        @endphp
                        <td class="text-center tabular-nums">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell($sum > 0 ? $sum : null) }}</td>
                    @endforeach
                    <td class="text-center tabular-nums">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell($grandTotal > 0 ? $grandTotal : null) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
