<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $job->title }} — Job announcement</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; line-height: 1.4; margin: 0; padding: 16px 20px; }
        .header { text-align: center; border-bottom: 2px solid #1e3a5f; padding-bottom: 12px; margin-bottom: 18px; }
        .header h1 { margin: 0; font-size: 16pt; color: #1e3a5f; }
        .header .sub { font-size: 9pt; color: #666; margin-top: 4px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta td { padding: 5px 8px 5px 0; vertical-align: top; }
        .meta .label { width: 34%; font-weight: bold; color: #555; text-transform: uppercase; font-size: 9px; }
        .meta .value { color: #222; }
        .section { margin-bottom: 14px; page-break-inside: avoid; }
        .section-title { font-size: 11px; font-weight: bold; color: #1e3a5f; text-transform: uppercase; margin: 0 0 6px 0; border-bottom: 1px solid #d9e2ef; padding-bottom: 3px; }
        .section-body { margin: 0; }
        .section-body p { margin: 0 0 6px 0; }
        ul { margin: 0; padding-left: 18px; }
        li { margin-bottom: 3px; }
        .channels { margin: 0; padding-left: 18px; }
        .footer { margin-top: 22px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 8pt; color: #666; text-align: center; }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>NAVTTC — Job announcement</h1>
        <div class="sub">{{ $job->title }}</div>
        <div class="sub">Generated on {{ now()->format('d F Y, H:i') }}</div>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Reference</td>
            <td class="value">{{ $job->jobCode ?: '—' }}</td>
            <td class="label">BPS scale</td>
            <td class="value">{{ $job->bps ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Vacancies</td>
            <td class="value">{{ $job->positionsCount }}</td>
            <td class="label">Closing date</td>
            <td class="value">{{ $job->closesAt ? \Illuminate\Support\Carbon::parse($job->closesAt)->format('d M Y') : '—' }}</td>
        </tr>
        <tr>
            <td class="label">Location</td>
            <td class="value">{{ $job->location ?: 'As per NAVTTC policy' }}</td>
            <td class="label">Appointment mode</td>
            <td class="value">{{ $job->appointmentModeName() !== '' ? $job->appointmentModeName() : '—' }}</td>
        </tr>
        <tr>
            <td class="label">Experience</td>
            <td class="value">{{ $experienceLabel }}</td>
            <td class="label">Status</td>
            <td class="value">{{ $statusLabel }}</td>
        </tr>
        <tr>
            <td class="label">Distribution</td>
            <td class="value" colspan="3">{{ $publishSummary }}</td>
        </tr>
    </table>

    @foreach($sections as $section)
        <div class="section">
            <h2 class="section-title">{{ $section['label'] }}</h2>
            <div class="section-body">
                @if($section['label'] === 'OVERVIEW')
                    <p>{{ $section['lines'][0] ?? '' }}</p>
                @else
                    <ul>
                        @foreach($section['lines'] as $line)
                            <li>{{ ltrim($line, "•- \t") }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endforeach

    <div class="section">
        <h2 class="section-title">How to apply</h2>
        <div class="section-body">
            @if(filled($job->applicationEmail))
                <p>Send your application with CV and required documents to: {{ $job->applicationEmail }}</p>
            @else
                <p>Contact HR for application instructions.</p>
            @endif
        </div>
    </div>

    @if(count($publishChannels) > 0)
        <div class="section">
            <h2 class="section-title">Published on</h2>
            <ul class="channels">
                @foreach($publishChannels as $channel)
                    <li>{{ $channel['label'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="footer">
        NAVTTC — Job announcement. For official use only.
    </div>
</body>
</html>
