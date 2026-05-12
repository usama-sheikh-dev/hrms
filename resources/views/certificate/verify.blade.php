<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate verification — {{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 36rem; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
        .ok { color: #166534; }
        .fail { color: #991b1b; }
        code { background: #f4f4f5; padding: 0.15rem 0.35rem; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Certificate verification</h1>
    <p>Registration / institute code: <code>{{ $regNo }}</code></p>

    @if ($verified && $institute)
        <p class="ok"><strong>Verified.</strong> This code matches an institute record.</p>
        <p><strong>Name:</strong> {{ $institute->instituteName ?? '—' }}</p>
    @else
        <p class="fail"><strong>Not found.</strong> No institute matches this code.</p>
    @endif
</body>
</html>
