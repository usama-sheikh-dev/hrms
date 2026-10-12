@php
    /** @var list<string> $headers */
    /** @var list<list<string|int|float|null>> $rows */
    $mode = $mode ?? 'pdf';
    $title = $title ?? __('Employee report');
    $generatedAt = $generatedAt ?? now()->format('d-m-Y H:i:s');
    $emptyMessage = $emptyMessage ?? __('No employees match the selected filters.');
    $returnUrl = filled($returnUrl ?? null) ? (string) $returnUrl : '';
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
        .no-print-actions {
            margin-bottom: 12px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .no-print-actions button {
            padding: 6px 12px;
            cursor: pointer;
        }
        @media print {
            body { margin: 8mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @if($mode === 'print')
        {{-- Toolbar only matters if the print URL is opened in a visible tab; silent iframe print hides this. --}}
        <div class="no-print no-print-actions" id="hrms-print-toolbar" hidden>
            <button type="button" id="hrms-print-confirm" onclick="window.print()">
                {{ __('Print') }}
            </button>
            <button type="button" id="hrms-print-cancel" onclick="hrmsReturnToReport()">
                {{ __('Cancel') }}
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
            (function () {
                var returnUrl = @json($returnUrl);
                var returned = false;
                var inFrame = window.self !== window.top;

                // Visible tab fallback only — silent iframe print never shows this page.
                if (! inFrame) {
                    var toolbar = document.getElementById('hrms-print-toolbar');
                    if (toolbar) {
                        toolbar.hidden = false;
                    }
                }

                window.hrmsReturnToReport = function () {
                    if (returned) {
                        return;
                    }
                    returned = true;

                    if (inFrame) {
                        try {
                            parent.postMessage({ type: 'hrms-print-done' }, window.location.origin);
                        } catch (e) {}
                        return;
                    }

                    try {
                        window.close();
                    } catch (e) {}

                    setTimeout(function () {
                        if (! window.closed) {
                            if (returnUrl) {
                                window.location.href = returnUrl;
                            } else if (window.history.length > 1) {
                                window.history.back();
                            }
                        }
                    }, 150);
                };

                if (! inFrame) {
                    window.addEventListener('afterprint', function () {
                        window.hrmsReturnToReport();
                    });

                    window.addEventListener('load', function () {
                        setTimeout(function () {
                            window.focus();
                            window.print();
                        }, 250);
                    });
                }
            })();
        </script>
    @endif
</body>
</html>
