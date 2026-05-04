@extends('emails.layouts.nvqf-branded')

@section('email_title', 'Visit assignment confirmed')

@section('preheader')
Your visit assignment is confirmed for {{ $institute->instituteName ?? 'the institute' }}.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">{{ $invitation->user->Name ?? $invitation->user->name ?? 'Evaluator' }}</strong>,
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                Thank you for accepting the invitation. You have been assigned as <strong style="color:#286b47;">{{ ucfirst($invitation->role) }}</strong> for the following visit:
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

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding:8px 0 0;">
            <p style="margin:0;font-size:16px;line-height:1.55;color:#334155;">You will receive further instructions regarding the visit in due course.</p>
            <p style="margin:20px 0 0;font-size:15px;line-height:1.55;color:#334155;">Thank you for your participation.</p>
        </td>
    </tr>
</table>
@endsection
