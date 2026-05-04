@extends('emails.layouts.nvqf-branded')

@section('email_title')
@if(($emailPurpose ?? 'visit') === 'visit')
Visit Invitation
@else
{{ $instEmailTitle }}
@endif
@endsection

@section('preheader')
@if(($emailPurpose ?? 'visit') === 'visit')
You are invited as {{ ucfirst($invitation->role) }} for a visit to {{ $institute->instituteName ?? 'an institute' }}. Respond before {{ $expiryDate->format('d M Y, H:i') }} ({{ config('app.timezone') }}).
@else
{{ $instPreheader }}
@endif
@endsection

@section('content')
@if(($emailPurpose ?? 'visit') === 'visit')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">{{ $invitation->user->Name ?? $invitation->user->name ?? 'Evaluator' }}</strong>,
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                You have been invited to participate as a <strong style="color:#286b47;">{{ ucfirst($invitation->role) }}</strong> for the following institute visit:
            </p>
        </td>
    </tr>
</table>

{{-- Detail card --}}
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
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;color:#64748b;">Proposed visit date</td>
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;font-weight:600;color:#0f172a;">{{ $visit->visitDate ? \Carbon\Carbon::parse($visit->visitDate)->format('l, d M Y') : 'N/A' }}</td>
                </tr>
                @if($invitation->role === 'assessor' && $invitation->sequence)
                <tr>
                    <td style="padding:6px 0;color:#64748b;">Assessor sequence</td>
                    <td style="padding:6px 0;font-weight:600;color:#0f172a;">{{ $invitation->sequence }}</td>
                </tr>
                @endif
            </table>
        </td>
    </tr>
</table>

{{-- Notes --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:0 0 10px;font-size:14px;font-weight:700;color:#0f172a;">Important</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-size:14px;line-height:1.6;color:#475569;">
                <tr>
                    <td style="padding:4px 0 4px 0;vertical-align:top;width:22px;color:#33905b;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">You may accept up to <strong>{{ config('visit.monthly_visit_cap', 5) }}</strong> visits per calendar month.</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;vertical-align:top;color:#33905b;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">
                        Invitation link expiration due date: <strong>{{ $expiryDate->format('d M Y, H:i') }}</strong> ({{ config('app.timezone') }}).
                    </td>
                </tr>
                <tr>
                    <td style="padding:4px 0;vertical-align:top;color:#33905b;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">Use the secure link below — it will expire after that date.</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- CTA --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:28px 0 16px;">
    <tr>
        <td align="center">
            <a href="{{ $responseUrl }}" style="display:inline-block;padding:14px 32px;background-color:#33905b;border-radius:999px;color:#ffffff !important;font-size:16px;font-weight:700;text-decoration:none;letter-spacing:0.02em;">Respond to invitation</a>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding:8px 0 0;">
            <p style="margin:0;font-size:12px;line-height:1.55;color:#94a3b8;word-break:break-all;">
                If the button does not work, copy and paste this link into your browser:<br>
                <a href="{{ $responseUrl }}" style="color:#33905b;">{{ $responseUrl }}</a>
            </p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding-top:24px;">
            <p style="margin:0;font-size:15px;line-height:1.55;color:#334155;">Thank you for your participation.</p>
        </td>
    </tr>
</table>
@else
@include('emails.partials.institute-registration-notification-inner')
@endif
@endsection
