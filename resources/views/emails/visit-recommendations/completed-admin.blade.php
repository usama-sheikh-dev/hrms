@extends('emails.layouts.nvqf-branded')

@section('email_title', 'Recommendations completed')

@section('preheader')
{{ $batch->institute->instituteName ?? 'An institute' }} has submitted responses to NAVTTC visit recommendations.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                The institute <strong style="color:#0f172a;">{{ $batch->institute->instituteName ?? 'N/A' }}</strong>
                has completed and submitted responses for the NAVTTC recommendations sent on
                {{ $batch->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}.
            </p>
            <p style="margin:0 0 24px;font-size:16px;line-height:1.55;color:#334155;">
                Application ID: <strong>#{{ $batch->inst_application_id }}</strong>
            </p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom:24px;">
    <tr>
        <td align="center" style="padding:8px 0 24px;">
            <a href="{{ $applicationDetailsUrl }}"
               style="display:inline-block;padding:14px 28px;background:linear-gradient(135deg,#42a870 0%,#33905b 100%);color:#ffffff !important;text-decoration:none;font-weight:700;font-size:16px;border-radius:9999px;">
                View application
            </a>
        </td>
    </tr>
</table>

<p style="margin:0;font-size:14px;line-height:1.5;color:#64748b;word-break:break-all;">
    {{ $applicationDetailsUrl }}
</p>
@endsection
