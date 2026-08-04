<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Connecting') }} — NVQF</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    {{--
      Palette aligned with resources/views/filament/auth/login.blade.php (.nvqf-login-page).
      Primary = portal blue (Sign In button / labels), not green.
    --}}
    <style>
        :root {
            --nvqf-blue: #4B62BE;
            --nvqf-blue2: #2F4798;
            --nvqf-login-bluebg: rgba(75, 98, 190, 0.08);
            --nvqf-login-text: #0F1729;
            --nvqf-login-text2: #526080;
            --nvqf-login-border: #E2E8F5;
            --nvqf-login-surface: #FFFFFF;
        }
        * { box-sizing: border-box; }
        html, body {
            height: 100%;
            margin: 0;
        }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: 15px;
            color: var(--nvqf-login-text);
            /* Same background as Sign In page */
            background: var(--nvqf-login-bluebg);
            background-image: radial-gradient(rgba(75, 98, 190, 0.12) 1px, transparent 1px);
            background-size: 20px 20px;
            -webkit-font-smoothing: antialiased;
        }
        .sso-shell {
            width: 100%;
            max-width: 26rem;
        }
        .sso-card {
            background: var(--nvqf-login-surface);
            border-radius: 20px;
            border: 1px solid var(--nvqf-login-border);
            box-shadow:
                0 4px 24px rgba(15, 23, 41, 0.08),
                0 12px 48px rgba(15, 23, 41, 0.06);
            padding: 2rem 1.75rem 2.25rem;
            text-align: center;
        }
        .sso-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            margin-bottom: 1.35rem;
            padding: 0.35rem 0.85rem;
            border-radius: 9999px;
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--nvqf-blue2);
            background: rgba(75, 98, 190, 0.1);
            border: 1px solid rgba(75, 98, 190, 0.2);
        }
        .sso-brand svg {
            width: 1rem;
            height: 1rem;
            color: var(--nvqf-blue);
        }
        .sso-icon-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 1.25rem;
        }
        .sso-icon-wrap svg {
            width: 2.75rem;
            height: 2.75rem;
            color: var(--nvqf-blue2);
            opacity: 0.95;
        }
        /* Simple circular loader — same visual language as portal btn (ri-loader + spin): single ring, primary blue */
        .sso-spinner-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
        }
        .sso-spinner {
            width: 2.75rem;
            height: 2.75rem;
            border: 3px solid rgba(47, 71, 152, 0.2);
            border-top-color: var(--nvqf-blue2);
            border-radius: 50%;
            animation: sso-spin 0.85s linear infinite;
        }
        @keyframes sso-spin {
            to { transform: rotate(360deg); }
        }
        .sso-title {
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin: 0 0 0.65rem;
            line-height: 1.35;
            color: var(--nvqf-login-text);
        }
        .sso-sub {
            margin: 0 auto;
            max-width: 20rem;
            font-size: 0.7rem;
            line-height: 1.55;
            color: var(--nvqf-login-text2);
            font-weight: 500;
        }
        .sso-noscript {
            margin-top: 1.5rem;
            font-size: 0.875rem;
        }
        .sso-noscript a {
            color: var(--nvqf-blue);
            font-weight: 700;
            text-decoration: none;
        }
        .sso-noscript a:hover {
            text-decoration: underline;
        }
        @media (prefers-reduced-motion: reduce) {
            .sso-spinner {
                animation: none;
                border-top-color: rgba(47, 71, 152, 0.55);
            }
        }
    </style>
</head>
<body>
    <div class="sso-shell">
        <div class="sso-card" role="status" aria-live="polite" aria-busy="true">
            <div class="sso-icon-wrap" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                </svg>
            </div>
            <div class="sso-spinner-wrap">
                <div class="sso-spinner" aria-hidden="true"></div>
            </div>
            <p class="sso-title">{{ $systemName }}</p>
            <p class="sso-sub">{{ __('Signing you in securely. You will be redirected to the application in a moment.') }}</p>
            <noscript>
                <p class="sso-noscript">
                    <a href="{{ $redirectUrl }}">{{ __('Continue to the application') }}</a>
                </p>
            </noscript>
        </div>
    </div>
    <script>
        (function () {
            var url = @json($redirectUrl);
            function go() {
                window.location.replace(url);
            }
            function afterPaint() {
                requestAnimationFrame(function () {
                    requestAnimationFrame(go);
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', afterPaint);
            } else {
                afterPaint();
            }
        })();
    </script>
</body>
</html>
