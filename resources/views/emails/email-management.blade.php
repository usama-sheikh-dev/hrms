@extends('emails.layouts.nvqf-branded')

@php
    $subjectLine = $details['title'] ?? config('app.name');
    $preheaderText = $details['preheader'] ?? '';
    if ($preheaderText === '') {
        $stripped = trim(preg_replace('/\s+/', ' ', strip_tags($details['body'] ?? '')));
        $preheaderText = \Illuminate\Support\Str::limit($stripped, 180);
    }
    if ($preheaderText === '') {
        $preheaderText = $subjectLine;
    }
@endphp

@section('email_title')
{{ $subjectLine }}
@endsection

@section('preheader')
{{ $preheaderText }}
@endsection

@section('content')
{{-- Same outer structure as visit-invitation.blade.php (content block): presentation table + body typography --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <div style="font-size:16px;line-height:1.55;color:#334155;">
                {!! $details['body'] !!}
            </div>
        </td>
    </tr>
</table>

{{-- Same closing table as visit-invitation.blade.php (lines 108–114) --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
    <tr>
        <td style="padding-top:24px;">
            <p style="margin:0;font-size:15px;line-height:1.55;color:#334155;">Thank you for your participation.</p>
        </td>
    </tr>
</table>
@endsection

@section('footer_note')
This message relates to the NAVTTC institute registration process. Please do not reply to this email unless a contact address was given in the message above.
@endsection
