<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">{{ $greetingName }}</strong>,
            </p>
            <div style="margin:0 0 20px;font-size:16px;line-height:1.55;color:#334155;">
                {!! $mainHtml !!}
            </div>
        </td>
    </tr>
</table>

@if(!empty($registrationNumberHighlight))
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:8px 0 24px;">
    <tr>
        <td align="center" style="padding:20px 16px;background-color:#ecf8f2;border:1px solid #c5e6d4;border-radius:10px;">
            <p style="margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#286b47;">Registration number</p>
            <p style="margin:0;font-size:22px;font-weight:700;color:#0f172a;letter-spacing:0.04em;">{{ $registrationNumberHighlight }}</p>
        </td>
    </tr>
</table>
@endif

@if(!empty($detailRows))
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#ecf8f2;border:1px solid #c5e6d4;border-radius:10px;border-left:4px solid #33905b;margin-bottom:24px;">
    <tr>
        <td style="padding:20px 20px 18px;">
            <p style="margin:0 0 14px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#286b47;">Details</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-size:15px;color:#1e293b;">
                @foreach($detailRows as $label => $value)
                <tr>
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;color:#64748b;width:38%;vertical-align:top;">{{ $label }}</td>
                    <td style="padding:6px 0;border-bottom:1px solid #d1e7dd;font-weight:600;color:#0f172a;">{{ $value }}</td>
                </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>
@endif

@if(!empty($ctaUrl) && !empty($ctaLabel))
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:28px 0 16px;">
    <tr>
        <td align="center">
            <a href="{{ $ctaUrl }}" style="display:inline-block;padding:14px 32px;background-color:#33905b;border-radius:999px;color:#ffffff !important;font-size:16px;font-weight:700;text-decoration:none;letter-spacing:0.02em;">{{ $ctaLabel }}</a>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding:8px 0 0;">
            <p style="margin:0;font-size:12px;line-height:1.55;color:#94a3b8;word-break:break-all;">
                If the button does not work, copy and paste this link into your browser:<br>
                <a href="{{ $ctaUrl }}" style="color:#33905b;">{{ $ctaUrl }}</a>
            </p>
        </td>
    </tr>
</table>
@endif

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding-top:8px;">
            <p style="margin:0;font-size:14px;line-height:1.55;color:#64748b;">
            If you have questions, please contact the administration.</p>
        </td>
    </tr>
</table>
