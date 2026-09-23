<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>HRMS Email Notifications Catalog</title>
    <style>
        @page { margin: 28px 32px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
        }
        h1 {
            font-size: 22px;
            color: #2f4798;
            margin: 0 0 6px;
        }
        h2 {
            font-size: 15px;
            color: #2f4798;
            margin: 0 0 8px;
            padding-bottom: 4px;
            border-bottom: 2px solid #c8d4ec;
        }
        .meta { color: #64748b; font-size: 10px; margin-bottom: 18px; }
        .intro {
            background: #eef2fb;
            border-left: 4px solid #2f4798;
            padding: 10px 12px;
            margin-bottom: 18px;
        }
        .toc { margin: 0 0 22px; padding-left: 18px; }
        .toc li { margin-bottom: 4px; }
        .section {
            page-break-before: always;
            margin-bottom: 16px;
        }
        .section:first-of-type { page-break-before: auto; }
        .badge {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            font-size: 9px;
            font-weight: bold;
            padding: 2px 7px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .field-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin: 10px 0 3px;
        }
        .field-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            margin-bottom: 4px;
        }
        .email-frame {
            margin-top: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
            background: #eceff7;
            padding: 8px;
        }
        .email-frame table { width: 100% !important; max-width: 100% !important; }
        .email-frame img { max-width: 90px; height: auto; }
        .cover-title { margin-top: 40px; }
        .cover-sub { color: #64748b; font-size: 12px; margin-bottom: 28px; }
    </style>
</head>
<body>
    <div class="cover-title">
        <h1>HRMS Email Notifications Catalog</h1>
        <p class="cover-sub">NAVTTC Human Resources Management System — implemented (enabled) activity emails</p>
    </div>

    <p class="meta">Generated: {{ $generatedAt }} &nbsp;|&nbsp; Sample employee: Ahmad Khan</p>

    <div class="intro">
        Each section describes when the email is sent, the subject line, and a visual preview of the branded HTML email as delivered to the employee.
        Only activities currently enabled in <code>config/hrms_notifications.php</code> (plus password reset) are included.
    </div>

    <p class="field-label">Contents</p>
    <ol class="toc">
        @foreach($sections as $i => $section)
            <li><strong>{{ $section['label'] }}</strong> — {{ $section['key'] }}</li>
        @endforeach
    </ol>

    @foreach($sections as $section)
        <div class="section">
            <h2>{{ $section['label'] }} <span class="badge">Enabled</span></h2>

            <p class="field-label">Activity key</p>
            <div class="field-box"><code>{{ $section['key'] }}</code></div>

            <p class="field-label">When it is sent</p>
            <div class="field-box">{{ $section['scenario'] }}</div>

            <p class="field-label">Email subject</p>
            <div class="field-box">{{ $section['subject'] }}</div>

            <p class="field-label">Email preview</p>
            <div class="email-frame">
                {!! $section['email_html'] !!}
            </div>
        </div>
    @endforeach
</body>
</html>
