{{-- Logo row: shared by nvqf-branded layout (visit-invitation, email-management, etc.). Uses absolute asset URL for email clients. --}}
@php
    $nvqfLogoUrl = file_exists(public_path('images/navttclogo.png'))
        ? asset('images/navttclogo.png')
        : asset('images/navttcside.png');
@endphp
<tr>
    <td style="padding:28px 24px;text-align:center;">
        <img src="{{ $nvqfLogoUrl }}" alt="{{ config('app.name') }}" width="115" height="auto" style="display:block;max-width:200px;width:115px;height:auto;margin:0 auto 14px;border:0;outline:none;text-decoration:none;">
        <p style="margin:0;color:#33905b;font-size:11px;font-weight:600;letter-spacing:0.12em;text-transform:uppercase;opacity:0.95;">{{ config('app.name', 'Institute Registration System') }}</p>
    </td>
</tr>
