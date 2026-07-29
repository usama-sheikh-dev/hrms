{{--
    HRMS branded HTML email shell — same layout/structure as registration_sys nvqf-branded.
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
<body style="margin:0;padding:0;background-color:#eceff7;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;">
    @hasSection('preheader')
    <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">@yield('preheader')</div>
    @endif
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#eceff7;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:600px;margin:0 auto;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(15,23,42,0.08);">
                    @php
                        $hrmsLogoPath = public_path('images/navttclogo.png');
                        if (! is_file($hrmsLogoPath)) {
                            $hrmsLogoPath = public_path('images/navttcside.png');
                        }
                        // Embed as data-URI so local HTML previews and mail clients both show the logo
                        // (asset()/APP_URL fails when opening preview files without the local server running).
                        $hrmsEmailLogoUrl = null;
                        if (is_file($hrmsLogoPath)) {
                            $mime = str_ends_with(strtolower($hrmsLogoPath), '.png') ? 'image/png' : 'image/jpeg';
                            $hrmsEmailLogoUrl = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($hrmsLogoPath));
                        }
                    @endphp
                    <tr>
                        <td style="padding:0;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:linear-gradient(135deg,#4b62be 0%,#2f4798 100%);border-bottom:1px solid rgba(255,255,255,0.12);">
                                <tr>
                                    <td align="center" style="padding:22px 20px 20px;">
                                        <div class="logo-area" style="box-sizing:border-box;width:100%;max-width:100%;text-align:center;">
                                            @if($hrmsEmailLogoUrl)
                                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 10px;">
                                                <tr>
                                                    <td align="center" style="width:40px;height:40px;border-radius:12px;background:#ffffff;border:1px solid rgba(255,255,255,0.35);box-shadow:0 1px 2px rgba(15,23,42,0.06);overflow:hidden;">
                                                        <img src="{{ $hrmsEmailLogoUrl }}" alt="" width="90" height="65" style="display:block;width:90px;height:65px;margin:2px auto;object-fit:contain;border:0;outline:none;text-decoration:none;">
                                                    </td>
                                                </tr>
                                            </table>
                                            @endif
                                            <div class="logo-name" style="font-weight:700;font-size:14px;line-height:1.25;color:#ffffff;">{{ config('app.name', 'HRMS') }}</div>
                                            <div class="logo-sub" style="margin-top:3px;font-size:10px;line-height:1.5;color:rgba(255,255,255,0.7);">National TVET Integrated<br>Database Management System</div>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    {{-- Body --}}
                    <tr>
                        <td style="border-top:1px solid #e2e8f0;padding:0px 28px 8px;color:#1e293b;font-size:16px;line-height:1.5;">
                            @yield('content')
                        </td>
                    </tr>
                    {{-- Footer --}}
                    <tr>
                        <td style="padding:20px 28px 28px;border-top:1px solid #e2e8f0;background-color:#f8f9fc;">
                            <p style="margin:0 0 8px;color:#64748b;font-size:12px;line-height:1.55;text-align:center;">
                                {{ config('app.name', 'HRMS') }} · NAVTTC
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
