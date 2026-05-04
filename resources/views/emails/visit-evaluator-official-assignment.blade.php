@extends('emails.layouts.nvqf-branded')

@section('email_title', 'Official visit assignment')

@section('preheader')
You are officially assigned for {{ $institute->instituteName ?? 'a visit' }} — open Visit Assigned to view details.
@endsection

@section('content')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">{{ $user->Name ?? $user->name ?? 'Evaluator' }}</strong>,
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                Thank you for accepting the invitation. You have been <strong>officially assigned</strong> as <strong style="color:#286b47;">{{ ucfirst($roleLabel) }}</strong> for the following visit:
            </p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#ecf8f2;border:1px solid #c5e6d4;border-radius:10px;border-left:4px solid #33905b;margin-bottom:24px;">
    <tr>
        <td style="padding:20px 20px 18px;">
            <p style="margin:0 0 14px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#286b47;">Visit details</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-size:15px;color:#1e293b;">
                <tr>
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;color:#64748b;width:38%;">Institute</td>
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;font-weight:600;color:#0f172a;">{{ $institute->instituteName ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;color:#64748b;">District</td>
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;font-weight:600;color:#0f172a;">{{ $institute->district->districtName ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b;">Visit date</td>
                    <td style="padding:6px 0;font-weight:600;color:#0f172a;">{{ $visit->visitDate ? \Carbon\Carbon::parse($visit->visitDate)->format('l, d M Y') : 'N/A' }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- CTA — links to Filament Visit Assigned → view this visit (uses APP_URL) --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:28px 0 16px;">
    <tr>
        <td align="center">
            <a href="{{ $openAssignedVisitUrl }}" style="display:inline-block;padding:14px 32px;background-color:#33905b;border-radius:999px;color:#ffffff !important;font-size:16px;font-weight:700;text-decoration:none;letter-spacing:0.02em;">View assigned visit</a>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding:8px 0 0;">
            <p style="margin:0;font-size:12px;line-height:1.55;color:#94a3b8;word-break:break-all;">
                If the button does not work, copy and paste this link into your browser:<br>
                <a href="{{ $openAssignedVisitUrl }}" style="color:#33905b;">{{ $openAssignedVisitUrl }}</a>
            </p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding-top:24px;">
            <p style="margin:0;font-size:15px;line-height:1.55;color:#334155;">If you have questions, please contact the administration.</p>
        </td>
    </tr>
</table>
@endsection
