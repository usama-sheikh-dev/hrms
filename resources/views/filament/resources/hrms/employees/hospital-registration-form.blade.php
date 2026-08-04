<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hospital Registration Form{{ filled($fileNumber ?? null) ? ' — '.$fileNumber : '' }}</title>
    <style>
        @page { margin: 12mm 14mm; }
        body { margin: 0; padding: 0; background: #fff; }
    </style>
</head>
<body>
@include('filament.resources.hrms.employees.partials.hospital-registration-form-content', ['forPdf' => true])
</body>
</html>
