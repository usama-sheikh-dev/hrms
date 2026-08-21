<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $header['name'] ?? 'Employee Profile' }} — {{ __('Employee Profile') }}</title>
    <style>
        /*
         * Visual language aligned with NVQS Institute Registration DomPDF standards
         * (Application Requirements / Visit Assessment Report):
         * navy #1e3a5f, DejaVu Sans, centered header rule, numbered sections,
         * label/value info tables, bordered data tables, official-use footer.
         */
        @page { margin: 14mm 12mm 16mm 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            color: #333;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .header {
            border-bottom: 2px solid #1e3a5f;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
            padding: 0;
        }
        .header-text {
            text-align: left;
            padding-right: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 16pt;
            color: #1e3a5f;
        }
        .header .sub {
            font-size: 9pt;
            color: #666;
            margin-top: 4px;
        }
        .header-photo-cell {
            width: 78px;
            text-align: right;
        }
        /* ~1" × 1" circular photo frame (top-right letterhead) */
        .header-photo-wrap {
            width: 72px;
            height: 72px;
            margin: 0 0 0 auto;
            border: 1px solid #999;
            border-radius: 50%;
            overflow: hidden;
        }
        .header-photo {
            width: 72px;
            height: 72px;
            display: block;
            border: 0;
            border-radius: 50%;
            object-fit: cover;
        }

        .section {
            margin-bottom: 16px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 11pt;
            font-weight: bold;
            color: #1e3a5f;
            border-bottom: 1px solid #ccc;
            padding-bottom: 4px;
            margin: 0 0 8px 0;
        }

        table.info {
            width: 100%;
            border-collapse: collapse;
        }
        table.info td {
            padding: 4px 8px;
            vertical-align: top;
            font-size: 10pt;
        }
        table.info td:first-child {
            font-weight: bold;
            width: 38%;
            color: #444;
        }

        table.compare {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin-top: 4px;
        }
        table.compare th,
        table.compare td {
            border: 1px solid #ccc;
            padding: 5px 6px;
            vertical-align: top;
        }
        table.compare th {
            background: #e8e8e8;
            font-weight: bold;
            color: #333;
            text-align: left;
        }

        .empty-msg {
            margin: 0;
            font-size: 9pt;
            color: #666;
            font-style: italic;
        }

        .summary-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px 12px;
            margin-bottom: 16px;
            font-size: 9pt;
            color: #555;
        }

        .footer {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #ccc;
            font-size: 8pt;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $empty = $emptyValue ?? 'N/A';
    $hasSection = fn (string $key): bool => in_array($key, $sections ?? [], true);
    $titleFor = fn (string $key, string $fallback): string => (string) (($sectionMeta[$key]['label'] ?? null) ?: $fallback);

    $orderedKeys = [];
    foreach ([
        \App\Support\HrmsEmployeeProfilePdfSections::PERSONAL,
        \App\Support\HrmsEmployeeProfilePdfSections::EMPLOYMENT,
        \App\Support\HrmsEmployeeProfilePdfSections::POSTING,
        \App\Support\HrmsEmployeeProfilePdfSections::SERVICE_RECORDS,
        \App\Support\HrmsEmployeeProfilePdfSections::EDUCATION,
        \App\Support\HrmsEmployeeProfilePdfSections::TRAINING,
        \App\Support\HrmsEmployeeProfilePdfSections::TRANSFER,
        \App\Support\HrmsEmployeeProfilePdfSections::DEPUTATION,
        \App\Support\HrmsEmployeeProfilePdfSections::DISCIPLINARY,
        \App\Support\HrmsEmployeeProfilePdfSections::EXTENSION,
        \App\Support\HrmsEmployeeProfilePdfSections::DOCUMENTS,
        \App\Support\HrmsEmployeeProfilePdfSections::DEATH_CASE,
        \App\Support\HrmsEmployeeProfilePdfSections::HOUSE_REQUISITION,
        \App\Support\HrmsEmployeeProfilePdfSections::MEDICAL_REIMBURSEMENT,
    ] as $key) {
        if ($hasSection($key)) {
            $orderedKeys[] = $key;
        }
    }

    // Section 1 is always Employee Summary; selected modules follow.
    $sectionNumber = 1;
    $numberFor = [];
    $sectionNumber++; // reserve 1 for summary
    foreach ($orderedKeys as $key) {
        $numberFor[$key] = $sectionNumber++;
    }
@endphp

<div class="header">
    <table class="header-table">
        <tr>
            <td class="header-text">
                <h1>{{ __('Employee Profile') }}</h1>
                <div class="sub">{{ __('NAVTTC HRMS – Employee Profile') }}</div>
                <div class="sub">{{ __('Generated on :date', ['date' => $generatedAt ?? now()->format('d F Y, H:i')]) }}</div>
            </td>
            <td class="header-photo-cell">
                @if(filled($profilePhotoDataUri ?? null))
                    <div class="header-photo-wrap">
                        <img
                            class="header-photo"
                            src="{{ $profilePhotoDataUri }}"
                            alt="{{ __('Profile photo') }}"
                            width="72"
                            height="72"
                        >
                    </div>
                @endif
            </td>
        </tr>
    </table>
</div>

{{-- 1. Employee Summary (mirrors Institute Details block in Assessment PDF) --}}
<div class="section">
    <div class="section-title">1. {{ __('Employee Summary') }}</div>
    <table class="info">
        <tr>
            <td>{{ __('Full Name') }}</td>
            <td>{{ $header['name'] ?? $empty }}</td>
        </tr>
        <tr>
            <td>{{ __('Employee Code') }}</td>
            <td>{{ $header['employeeCode'] ?? $empty }}</td>
        </tr>
        <tr>
            <td>{{ __('Designation') }}</td>
            <td>{{ $header['designation'] ?? $empty }}</td>
        </tr>
        <tr>
            <td>{{ __('Employee Type') }}</td>
            <td>{{ $header['employeeType'] ?? $empty }}</td>
        </tr>
        <tr>
            <td>{{ __('Email') }}</td>
            <td>{{ $header['email'] ?? $empty }}</td>
        </tr>
        <tr>
            <td>{{ __('Phone') }}</td>
            <td>{{ $header['phone'] ?? $empty }}</td>
        </tr>
        <tr>
            <td>{{ __('Status') }}</td>
            <td>{{ $header['status'] ?? $empty }}</td>
        </tr>
    </table>
</div>

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::PERSONAL))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::PERSONAL] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::PERSONAL, __('Personal Information')) }}</div>
        <table class="info">
            @foreach($personalFields ?? [] as $field)
                <tr>
                    <td>{{ $field['label'] }}</td>
                    <td>{{ $field['value'] }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::EMPLOYMENT))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::EMPLOYMENT] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::EMPLOYMENT, __('Employment Details')) }}</div>
        <table class="info">
            @foreach($employmentFields ?? [] as $field)
                <tr>
                    <td>{{ $field['label'] }}</td>
                    <td>{{ $field['value'] }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::POSTING))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::POSTING] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::POSTING, __('Posting Details')) }}</div>
        @if(! empty($postingRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th style="width:22%">{{ __('Date') }}</th>
                        <th style="width:28%">{{ __('Designation') }}</th>
                        <th>{{ __('Wing / Placement') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($postingRows as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['designation'] }}</td>
                            <td>{{ $row['placement'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No posting records recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::SERVICE_RECORDS))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::SERVICE_RECORDS] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::SERVICE_RECORDS, __('Service Records')) }}</div>
        @if(! empty($serviceRecordRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th>{{ __('Designation') }}</th>
                        <th>{{ __('Working as') }}</th>
                        <th>{{ __('From') }}</th>
                        <th>{{ __('To') }}</th>
                        <th style="width:12%">{{ __('Current') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($serviceRecordRows as $row)
                        <tr>
                            <td>{{ $row['designation'] }}</td>
                            <td>{{ $row['workingAs'] }}</td>
                            <td>{{ $row['from'] }}</td>
                            <td>{{ $row['to'] }}</td>
                            <td>{{ $row['current'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No service records recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::EDUCATION))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::EDUCATION] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::EDUCATION, __('Education')) }}</div>
        @if(! empty($educationRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th>{{ __('Qualification') }}</th>
                        <th>{{ __('Degree') }}</th>
                        <th>{{ __('Specialization') }}</th>
                        <th>{{ __('Technical / Courses') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($educationRows as $row)
                        <tr>
                            <td>{{ $row['qualification'] }}</td>
                            <td>{{ $row['degree'] }}</td>
                            <td>{{ $row['specialization'] }}</td>
                            <td>{{ $row['technical'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No education records recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::TRAINING))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::TRAINING] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::TRAINING, __('Training')) }}</div>
        @if(! empty($trainingRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Place') }}</th>
                        <th style="width:22%">{{ __('Dates') }}</th>
                        <th style="width:14%">{{ __('Type') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($trainingRows as $row)
                        <tr>
                            <td>{{ $row['title'] }}</td>
                            <td>{{ $row['place'] }}</td>
                            <td>{{ $row['dates'] }}</td>
                            <td>{{ $row['type'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No trainings recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::TRANSFER))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::TRANSFER] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::TRANSFER, __('Transfer')) }}</div>
        @if(! empty($transferRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th style="width:14%">{{ __('Effective') }}</th>
                        <th>{{ __('From') }}</th>
                        <th>{{ __('To') }}</th>
                        <th style="width:14%">{{ __('Order No.') }}</th>
                        <th style="width:12%">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transferRows as $row)
                        <tr>
                            <td>{{ $row['effectiveDate'] }}</td>
                            <td>{{ $row['from'] }}</td>
                            <td>{{ $row['to'] }}</td>
                            <td>{{ $row['orderNumber'] }}</td>
                            <td>{{ $row['status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No transfers recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::DEPUTATION))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::DEPUTATION] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::DEPUTATION, __('Deputation')) }}</div>
        @if(! empty($deputationRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th>{{ __('Parent Office') }}</th>
                        <th style="width:14%">{{ __('Joining') }}</th>
                        <th>{{ __('Against post') }}</th>
                        <th style="width:14%">{{ __('Pay scale') }}</th>
                        <th style="width:12%">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deputationRows as $row)
                        <tr>
                            <td>{{ $row['parentOffice'] }}</td>
                            <td>{{ $row['joining'] }}</td>
                            <td>{{ $row['against'] }}</td>
                            <td>{{ $row['payScale'] }}</td>
                            <td>{{ $row['status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No deputations recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::DISCIPLINARY))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::DISCIPLINARY] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::DISCIPLINARY, __('Disciplinary Proceedings')) }}</div>
        @if(! empty($disciplinaryRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th style="width:16%">{{ __('Type') }}</th>
                        <th>{{ __('Penalty') }}</th>
                        <th style="width:14%">{{ __('Date') }}</th>
                        <th style="width:22%">{{ __('Authority') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($disciplinaryRows as $row)
                        <tr>
                            <td>{{ $row['type'] }}</td>
                            <td>{{ $row['penalty'] }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['authority'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No disciplinary proceedings recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::EXTENSION))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::EXTENSION] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::EXTENSION, __('Extension')) }}</div>
        @if(! empty($extensionRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th>{{ __('Type of Charge') }}</th>
                        <th>{{ __('Designation') }}</th>
                        <th style="width:14%">{{ __('From') }}</th>
                        <th style="width:14%">{{ __('To') }}</th>
                        <th style="width:14%">{{ __('Duration') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($extensionRows as $row)
                        <tr>
                            <td>{{ $row['chargeType'] }}</td>
                            <td>{{ $row['designation'] }}</td>
                            <td>{{ $row['from'] }}</td>
                            <td>{{ $row['to'] }}</td>
                            <td>{{ $row['duration'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No extensions recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::DOCUMENTS))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::DOCUMENTS] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::DOCUMENTS, __('Documents')) }}</div>
        @if(! empty($documentRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th>{{ __('File name') }}</th>
                        <th style="width:35%">{{ __('Document type') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($documentRows as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['type'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No documents recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::DEATH_CASE))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::DEATH_CASE] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::DEATH_CASE, __('Death Case')) }}</div>
        @if(! empty($deathCaseRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th style="width:14%">{{ __('Date') }}</th>
                        <th>{{ __('Place') }}</th>
                        <th>{{ __('Cause') }}</th>
                        <th>{{ __('Next of kin') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deathCaseRows as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['place'] }}</td>
                            <td>{{ $row['cause'] }}</td>
                            <td>{{ $row['nextOfKin'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No death cases recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::HOUSE_REQUISITION))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::HOUSE_REQUISITION] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::HOUSE_REQUISITION, __('House Requisition')) }}</div>
        @if(! empty($houseRequisitionRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th style="width:28%">{{ __('Type of Accommodation') }}</th>
                        <th>{{ __('Address') }}</th>
                        <th style="width:24%">{{ __('Period') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($houseRequisitionRows as $row)
                        <tr>
                            <td>{{ $row['type'] }}</td>
                            <td>{{ $row['address'] }}</td>
                            <td>{{ $row['period'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No house requisitions recorded yet.') }}</p>
        @endif
    </div>
@endif

@if($hasSection(\App\Support\HrmsEmployeeProfilePdfSections::MEDICAL_REIMBURSEMENT))
    <div class="section">
        <div class="section-title">{{ $numberFor[\App\Support\HrmsEmployeeProfilePdfSections::MEDICAL_REIMBURSEMENT] }}. {{ $titleFor(\App\Support\HrmsEmployeeProfilePdfSections::MEDICAL_REIMBURSEMENT, __('Medical Reimbursement')) }}</div>
        @if(! empty($medicalReimbursementRows))
            <table class="compare">
                <thead>
                    <tr>
                        <th style="width:22%">{{ __('Amount') }}</th>
                        <th style="width:22%">{{ __('Date of sanction') }}</th>
                        <th>{{ __('Nature of treatment') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($medicalReimbursementRows as $row)
                        <tr>
                            <td>{{ $row['amount'] }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['nature'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty-msg">{{ __('No medical reimbursements recorded yet.') }}</p>
        @endif
    </div>
@endif

<div class="summary-box">
    {{ __('This report includes the employee summary and the selected profile sections checked at download time.') }}
</div>

<div class="footer">
    {{ __('This PDF is generated from the NAVTTC HRMS – Employee Profile module. For official use only.') }}
</div>
</body>
</html>
