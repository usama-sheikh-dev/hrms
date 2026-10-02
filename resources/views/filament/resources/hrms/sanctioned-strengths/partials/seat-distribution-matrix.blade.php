{{-- Sanctioned Strength seat-distribution matrix (Post × offices), sheet-style. --}}
@props([
    'matrix' => [],
    'emptyMessage' => null,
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
@endphp

<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-ss-alloc-matrix">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                <th class="text-start align-middle whitespace-nowrap" rowspan="2">{{ __('Post') }}</th>
                <th class="text-start align-middle whitespace-nowrap" rowspan="2">{{ __('BPS') }}</th>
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
                    <td class="text-start whitespace-nowrap">{{ $row['bps'] ?? '—' }}</td>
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

            @if ($rows !== [])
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
