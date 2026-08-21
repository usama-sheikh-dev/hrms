@extends('emails.layouts.hrms-branded')

@section('email_title')
Reset your password
@endsection

@section('preheader')
Reset your NAVTTC HRMS account password. This link expires in {{ $expireMinutes }} minutes. Do not share this email with anyone.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">{{ $userName }}</strong>,
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                We received a request to reset the password for your
                <strong style="color:#2f4798;">NAVTTC Online Human Resource Management System</strong> account.
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                Click the button below to choose a new password:
            </p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:8px 0 24px;">
    <tr>
        <td align="center">
            <a href="{{ $resetUrl }}"
               style="display:inline-block;padding:14px 28px;background-color:#2f4798;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;border-radius:8px;box-shadow:0 2px 8px rgba(47,71,152,0.35);">
                Reset Password
            </a>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:0 0 10px;font-size:14px;font-weight:700;color:#0f172a;">Important</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-size:14px;line-height:1.6;color:#475569;">
                <tr>
                    <td style="padding:4px 0;vertical-align:top;width:22px;color:#2f4798;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">This link is valid for <strong>{{ $expireMinutes }} minutes</strong> only.</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;vertical-align:top;color:#2f4798;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">You will need your <strong>current password</strong> to complete the reset.</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;vertical-align:top;color:#2f4798;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">Do not share this link with anyone.</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;vertical-align:top;color:#2f4798;font-weight:bold;">•</td>
                    <td style="padding:4px 0;">If you did not request a password reset, you can safely ignore this email. Your password will remain unchanged.</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding-top:16px;">
            <p style="margin:0 0 8px;font-size:13px;line-height:1.55;color:#64748b;">
                If the button does not work, copy and paste this link into your browser:
            </p>
            <p style="margin:0;font-size:13px;line-height:1.55;word-break:break-all;">
                <a href="{{ $resetUrl }}" style="color:#2f4798;text-decoration:none;font-weight:600;">{{ $resetUrl }}</a>
            </p>
        </td>
    </tr>
</table>
@endsection

@section('footer_note')
This is an automated security message. Please do not reply to this email.
@endsection
