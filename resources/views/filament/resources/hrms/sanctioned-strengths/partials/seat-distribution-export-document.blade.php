@php
    use App\Support\HrmsSanctionedStrengthAllocationMatrix;

    /** @var array{groups?: list<array<string, mixed>>, leaves?: list<array{key: string, label: string}>, rows?: list<array<string, mixed>>, columnTotals?: array<string, int>, grandTotal?: int} $matrix */
    $matrix = $matrix ?? [];
    $groups = $matrix['groups'] ?? [];
    $leaves = $matrix['leaves'] ?? [];
    $rows = $matrix['rows'] ?? [];
    $columnTotals = $matrix['columnTotals'] ?? [];
    $grandTotal = (int) ($matrix['grandTotal'] ?? 0);
    $title = $title ?? __('Seat distribution');
    $generatedAt = $generatedAt ?? now()->format('d-m-Y H:i:s');
    $emptyMessage = $emptyMessage ?? __('No seat allocations recorded.');
    $leafCount = count($leaves);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #0f172a;
            margin: 14px;
        }
        h1 {
            font-size: 15px;
            margin: 0 0 4px;
        }
        .meta {
            color: #64748b;
            margin-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 3px 5px;
            vertical-align: middle;
        }
        th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
        }
        th.text-start, td.text-start {
            text-align: left;
        }
        td.text-center {
            text-align: center;
        }
        tr.total td {
            background: #f8fafc;
            font-weight: 700;
        }
        .empty {
            text-align: center;
            color: #64748b;
            padding: 18px;
        }
        @media print {
            @page {
                size: landscape;
                margin: 6mm;
            }
            body {
                margin: 0;
            }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; page-break-after: auto; }
        }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        {{ __('Generated at :when', ['when' => $generatedAt]) }}
        · {{ __(':count post(s)', ['count' => count($rows)]) }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-start" rowspan="2">{{ __('Post') }}</th>
                <th rowspan="2">{{ __('Pay Scale') }}</th>
                @foreach ($groups as $group)
                    @if (($group['children'] ?? []) === [])
                        <th
                            rowspan="{{ (int) ($group['rowspan'] ?? 2) }}"
                            colspan="{{ (int) ($group['colspan'] ?? 1) }}"
                        >
                            {{ $group['label'] }}
                        </th>
                    @else
                        <th colspan="{{ (int) ($group['colspan'] ?? count($group['children'])) }}">
                            {{ $group['label'] }}
                        </th>
                    @endif
                @endforeach
            </tr>
            <tr>
                @foreach ($groups as $group)
                    @foreach ($group['children'] ?? [] as $child)
                        <th>{{ $child['label'] }}</th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="text-start">{{ $row['postName'] ?? '—' }}</td>
                    <td class="text-center">{{ $row['bps'] ?? '—' }}</td>
                    @foreach ($leaves as $leaf)
                        @php
                            $value = $row['cells'][$leaf['key']] ?? null;
                        @endphp
                        <td class="text-center">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell($value !== null ? (int) $value : null) }}</td>
                    @endforeach
                    <td class="text-center">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell((int) ($row['total'] ?? 0) ?: null) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 2 + $leafCount + 1 }}" class="empty">{{ $emptyMessage }}</td>
                </tr>
            @endforelse

            @if ($rows !== [])
                <tr class="total">
                    <td class="text-start" colspan="2">{{ __('Total') }}</td>
                    @foreach ($leaves as $leaf)
                        @php
                            $sum = (int) ($columnTotals[$leaf['key']] ?? 0);
                        @endphp
                        <td class="text-center">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell($sum > 0 ? $sum : null) }}</td>
                    @endforeach
                    <td class="text-center">{{ HrmsSanctionedStrengthAllocationMatrix::formatCell($grandTotal > 0 ? $grandTotal : null) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
