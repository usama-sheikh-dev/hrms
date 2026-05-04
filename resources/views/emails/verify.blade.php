@extends('emails.layouts.nvqf-branded')

@section('email_title')
Email verification — OTP
@endsection

@section('preheader')
Your one-time password for NAVTTC Online Institute Registration. Valid for 10 minutes. Do not share this code with anyone.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">User</strong>,
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                Thank you for registering with <strong style="color:#286b47;">NAVTTC Online Institute Registration Portal</strong>.
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                Your One-Time Password (OTP) for email verification is:
            </p>
        </td>
    </tr>
</table>

{{-- OTP highlight — same visual weight as registration number card in institute emails --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:8px 0 24px;">
    <tr>
        <td align="center" style="padding:24px 16px;background-color:#ecf8f2;border:1px solid #c5e6d4;border-radius:10px;border-left:4px solid #33905b;">
            <p style="margin:0 0 10px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#286b47;">Your verification code</p>
            <p style="margin:0;font-size:36px;font-weight:700;color:#33905b;letter-spacing:0.35em;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">{{ $otp }}</p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:0 0 10px;font-size:14px;font-weight:700;color:#0f172a;">Important</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-size:14px;line-height:1.6;color:#475569;">
                <tr>
                    <td style="padding:4px 0;vertical-align:top;width:22px;color:#33905b;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">This OTP is valid for <strong>10 minutes</strong> only.</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;vertical-align:top;color:#33905b;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">Do not share this OTP with anyone.</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;vertical-align:top;color:#33905b;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">If you did not request this OTP, you can safely ignore this email.</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding-top:20px;">
            <p style="margin:0;font-size:15px;line-height:1.55;color:#334155;">
                Enter this code on the verification page to complete your registration.
            </p>
        </td>
    </tr>
</table>

<!-- <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding-top:24px;">
            <p style="margin:0;font-size:14px;line-height:1.55;color:#64748b;">
                Best regards,<br>
                <span style="color:#0f172a;font-weight:600;">NAVTTC Institute Registration System</span>
            </p>
            <p style="margin:10px 0 0;font-size:13px;line-height:1.55;color:#64748b;">
                <a href="mailto:info.reg@navttc.gov.pk" style="color:#33905b;text-decoration:none;font-weight:600;">info.reg@navttc.gov.pk</a>
            </p>
        </td>
    </tr>
</table> -->
@endsection

@section('footer_note')
This is an automated message. Please do not reply to this email.
@endsection
