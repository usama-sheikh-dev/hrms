@php
    /** @var list<string> $headers */
    /** @var list<list<string|int|float|null>> $rows */
    $mode = $mode ?? 'pdf';
    $title = $title ?? __('Employee report');
    $generatedAt = $generatedAt ?? now()->format('d-m-Y H:i:s');
    $emptyMessage = $emptyMessage ?? __('No employees match the selected filters.');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #0f172a;
            margin: 16px;
        }
        h1 {
            font-size: 16px;
            margin: 0 0 4px;
        }
        .meta {
            color: #64748b;
            margin-bottom: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }
        th {
            background: #f1f5f9;
            font-weight: 700;
        }
        tr:nth-child(even) td {
            background: #f8fafc;
        }
        .empty {
            text-align: center;
            color: #64748b;
            padding: 18px;
        }
        @media print {
            body { margin: 8mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @if($mode === 'print')
        <div class="no-print" style="margin-bottom: 12px;">
            <button type="button" onclick="window.print()" style="padding: 6px 12px; cursor: pointer;">
                {{ __('Print') }}
            </button>
        </div>
    @endif

    <h1>{{ $title }}</h1>
    <div class="meta">
        {{ __('Generated at :when', ['when' => $generatedAt]) }}
        · {{ __(':count record(s)', ['count' => count($rows)]) }}
    </div>

    <table>
        <thead>
            <tr>
                @foreach($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ filled($cell) || $cell === 0 || $cell === '0' ? $cell : '—' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ max(count($headers), 1) }}">
                        {{ $emptyMessage }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($mode === 'print')
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () {
                    window.focus();
                    window.print();
                }, 250);
            });
        </script>
    @endif
</body>
</html>
