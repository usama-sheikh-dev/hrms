@extends('emails.layouts.hrms-branded')

@section('email_title')
{{ $emailTitle ?? 'HRMS Notification' }}
@endsection

@section('preheader')
{{ $preheaderText ?? '' }}
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <p style="margin:24px 0 16px;font-size:16px;line-height:1.55;color:#334155;">
                Dear <strong style="color:#0f172a;">{{ $greetingName ?? 'Employee' }}</strong>,
            </p>
            {!! $mainHtml !!}
        </td>
    </tr>
</table>

@if(! empty($detailRows))
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#eef2fb;border:1px solid #c8d4ec;border-radius:0 10px 10px 0;border-left:4px solid #2f4798;margin-bottom:24px;">
    <tr>
        <td style="padding:20px 20px 18px;">
            <p style="margin:0 0 14px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#2f4798;">Details</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-size:15px;color:#1e293b;">
                @foreach($detailRows as $row)
                    <tr>
                        <td style="padding:6px 0;border-bottom:1px solid #d1d9ea;color:#64748b;width:38%;vertical-align:top;">{{ $row['label'] ?? '' }}</td>
                        <td style="padding:6px 0;border-bottom:1px solid #d1d9ea;font-weight:600;color:#0f172a;vertical-align:top;">{{ $row['value'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>
@endif

@if(filled($ctaUrl ?? null) && filled($ctaLabel ?? null))
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom:24px;">
    <tr>
        <td align="center">
            <a href="{{ $ctaUrl }}" style="display:inline-block;padding:12px 22px;background:#2f4798;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">
                {{ $ctaLabel }}
            </a>
        </td>
    </tr>
</table>
@endif
@endsection
