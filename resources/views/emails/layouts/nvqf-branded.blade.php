{{--
    NVQS branded HTML email shell — table layout + inline styles for common clients.
  Brand greens align with public visit-invitation pages (#33905b family).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('email_title', config('app.name'))</title>
    <!--[if mso]>
    <style type="text/css">
        table { border-collapse: collapse; }
    </style>
    <![endif]-->
</head>
<body style="margin:0;padding:0;background-color:#e8f0ec;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;">
    @hasSection('preheader')
    <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">@yield('preheader')</div>
    @endif
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#e8f0ec;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:600px;margin:0 auto;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(15,23,42,0.08);">
                    {{-- Header: brand bar + logo --}}
                    <tr>
                        <td style="padding:28px 24px;text-align:center;">
                            <img src="{{ url('images/navttclogo.png') }}" alt="{{ config('app.name') }}" width="115" height="auto" style="display:block;max-width:200px;width:115px;height:auto;margin:0 auto 14px;border:0;outline:none;text-decoration:none;">
                            <p style="margin:0;color:#33905b;font-size:11px;font-weight:600;letter-spacing:0.12em;text-transform:uppercase;opacity:0.95;">{{ config('app.name', 'Institute Registration System') }}</p>
                        </td>
                    </tr>
                    {{-- Body --}}
                    <tr>
                        <td style="border-top: 1px solid #e2e8f0;padding: 0px 28px 8px;color:#1e293b;font-size:16px;line-height:1.5;">
                            @yield('content')
                        </td>
                    </tr>
                    {{-- Footer --}}
                    <tr>
                        <td style="padding:20px 28px 28px;border-top:1px solid #e2e8f0;background-color:#f8faf9;">
                            <p style="margin:0 0 8px;color:#64748b;font-size:12px;line-height:1.55;text-align:center;">
                                {{ config('app.name', 'Institute Registration System') }} · NVQS
                            </p>
                            <p style="margin:0;color:#94a3b8;font-size:11px;line-height:1.5;text-align:center;">
                                @yield('footer_note', 'This is an automated message. Please do not reply to this email.')
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
