@extends('emails.layouts.nvqf-branded')

@section('email_title', 'All invitations declined')

@section('preheader')
All visit invitations were declined for {{ $institute->instituteName ?? 'a visit' }}. Manual reassignment is required.
@endsection

@section('footer_note')
This is an automated notification for administrators. Please do not reply to this email.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <!-- <h1 style="margin:0 0 8px;font-size:22px;font-weight:700;color:#0f172a;line-height:1.25;">Manual reassignment required</h1>
            <p style="margin:0 0 8px;color:#64748b;font-size:14px;">All invitations for this visit were declined</p> -->
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear Administrator,
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                All invitations for the visit below have been <strong style="color:#b45309;">declined</strong>. Please manually reassign the convenor and assessors from the admin panel.
            </p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#fffbeb;border:1px solid #fde68a;border-radius:10px;border-left:4px solid #d97706;margin-bottom:24px;">
    <tr>
        <td style="padding:20px 20px 18px;">
            <p style="margin:0 0 14px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#b45309;">Visit summary</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-size:15px;color:#1e293b;">
                <tr>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;color:#78716c;width:38%;">Institute</td>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;font-weight:600;color:#0f172a;">{{ $institute->instituteName ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;color:#78716c;">District</td>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;font-weight:600;color:#0f172a;">{{ $institute->district->districtName ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;color:#78716c;">Proposed visit date</td>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;font-weight:600;color:#0f172a;">{{ $visit->visitDate ? \Carbon\Carbon::parse($visit->visitDate)->format('l, d M Y') : 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;color:#78716c;">Application ID</td>
                    <td style="padding:6px 0;border-bottom:1px solid #fcd34d;font-weight:600;color:#0f172a;">{{ $visit->applicationId ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#78716c;">Visit ID</td>
                    <td style="padding:6px 0;font-weight:600;color:#0f172a;">{{ $visit->instVisitId ?? 'N/A' }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding:8px 0 0;">
            <p style="margin:0;font-size:16px;line-height:1.55;color:#334155;"><strong>Next step:</strong> Open the registration admin panel, locate this visit, and assign a new convenor and/or assessors as required.</p>
        </td>
    </tr>
</table>
@endsection
