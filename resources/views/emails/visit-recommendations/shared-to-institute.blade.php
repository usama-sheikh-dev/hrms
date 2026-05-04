@extends('emails.layouts.nvqf-branded')

@section('email_title', 'NAVTTC recommendations')

@section('preheader')
NAVTTC has shared recommendations for {{ $batch->institute->instituteName ?? 'your institute' }}. Please review and respond using the link in this email.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">{{ trim((string) ($batch->institute?->principalName ?? '')) ?: 'Principal / Authorized representative' }}</strong>,
            </p>
            <p style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                NAVTTC has shared <strong style="color:#286b47;">{{ $batch->items->count() }}</strong>
                recommendation(s) for <strong>{{ $batch->institute->instituteName ?? 'your institute' }}</strong>.
                Please open the link below to review each item and submit your response (text or file as indicated).
            </p>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom:24px;">
    <tr>
        <td align="center" style="padding:8px 0 24px;">
            <a href="{{ $respondUrl }}"
               style="display:inline-block;padding:14px 28px;background:linear-gradient(135deg,#42a870 0%,#33905b 100%);color:#ffffff !important;text-decoration:none;font-weight:700;font-size:16px;border-radius:9999px;box-shadow:0 4px 14px rgba(51,144,91,0.35);">
                Review and respond
            </a>
        </td>
    </tr>
</table>

<p style="margin:0 0 16px;font-size:14px;line-height:1.5;color:#64748b;">
    If the button does not work, copy and paste this URL into your browser:<br>
    <span style="word-break:break-all;color:#33905b;">{{ $respondUrl }}</span>
</p>

@if($batch->token_expires_at)
    <p style="margin:16px 0 0;font-size:13px;color:#94a3b8;">
        This link is valid until {{ $batch->token_expires_at->timezone(config('app.timezone'))->format('d M Y, H:i') }} ({{ config('app.timezone') }}).
    </p>
@endif
@endsection
