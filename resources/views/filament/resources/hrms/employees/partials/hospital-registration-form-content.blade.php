@php
    $forPdf = (bool) ($forPdf ?? false);
    $emblemSrc = $forPdf ? ($emblemPath ?? '') : ($emblemUrl ?? '');
    $logoSrc = $forPdf ? ($logoPath ?? '') : ($logoUrl ?? '');
    $masterRows = [
        ['1. Name of Government Servant', $fullName ?? ''],
        ['2. Father’s Name', $fatherName ?? ''],
        ['3. Designation', $designation ?? ''],
        ['4. Pay Scale', $payScale ?? ''],
        ['5. CNIC Number', $cnic ?? ''],
        ['6. Present Address', $presentAddress ?? ''],
    ];
@endphp

@once
    <style>
        .hrf-doc {
            font-family: "Times New Roman", Times, "DejaVu Serif", serif;
            font-size: 12px;
            color: #000;
            line-height: 1.35;
            background: #fff;
        }
        .hrf-doc .hrf-wrap { width: 100%; max-width: 780px; margin: 0 auto; }
        .hrf-doc .hrf-header { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .hrf-doc .hrf-header td { vertical-align: middle; padding: 0; border: 0; }
        .hrf-doc .hrf-header .emblem { width: 78px; text-align: left; }
        .hrf-doc .hrf-header .logo { width: 92px; text-align: right; }
        .hrf-doc .hrf-header img.emblem-img { width: 68px; height: auto; }
        .hrf-doc .hrf-header img.logo-img { width: 82px; height: auto; }
        .hrf-doc .hrf-header .center { text-align: center; padding: 0 6px; }
        .hrf-doc .hrf-header .gov {
            font-size: 13px;
            font-weight: 700;
            color: #1a7a3a;
            margin: 0 0 2px;
            letter-spacing: 0.02em;
        }
        .hrf-doc .hrf-header .org {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 3px;
            color: #000;
        }
        .hrf-doc .hrf-header .addr { font-size: 11px; color: #000; margin: 0; }
        .hrf-doc .hrf-header .phone { font-size: 11px; color: #000; margin: 1px 0 0; }
        .hrf-doc .hrf-header .phone a,
        .hrf-doc .hrf-header .phone .url {
            color: #0563c1;
            text-decoration: underline;
        }
        .hrf-doc .hrf-title {
            text-align: center;
            font-size: 15px;
            font-weight: 700;
            text-decoration: underline;
            text-transform: uppercase;
            margin: 14px 0 10px;
            color: #000;
        }
        .hrf-doc .hrf-intro {
            font-size: 12px;
            text-align: justify;
            margin: 0 0 12px;
        }
        .hrf-doc .hrf-master {
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
            text-transform: uppercase;
            margin: 0 0 6px;
        }
        /* MASTER CARD — exact 2-column bordered table */
        .hrf-doc .hrf-master-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0 0 14px;
            border: 1px solid #000;
        }
        .hrf-doc .hrf-master-table td {
            border: 1px solid #000;
            padding: 7px 8px;
            font-size: 12px;
            vertical-align: middle;
            color: #000;
            background: #fff;
        }
        .hrf-doc .hrf-master-table td.label {
            width: 38%;
            text-align: left;
            white-space: nowrap;
            font-weight: 400;
        }
        .hrf-doc .hrf-master-table td.value {
            width: 62%;
            text-align: left;
            min-height: 22px;
        }
        .hrf-doc .hrf-section {
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
            text-transform: uppercase;
            margin: 2px 0 6px;
        }
        /* FAMILY MEMBERS — exact 5-column bordered table */
        .hrf-doc .hrf-family {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0 0 12px;
            border: 1px solid #000;
        }
        .hrf-doc .hrf-family th,
        .hrf-doc .hrf-family td {
            border: 1px solid #000;
            padding: 6px 4px;
            font-size: 12px;
            text-align: center;
            vertical-align: middle;
            color: #000;
            background: #fff;
            font-weight: 400;
            height: 26px;
        }
        .hrf-doc .hrf-family th {
            font-weight: 700;
            background: #fff;
        }
        .hrf-doc .hrf-family .sr { width: 10%; }
        .hrf-doc .hrf-family .name { width: 38%; }
        .hrf-doc .hrf-family .age { width: 16%; }
        .hrf-doc .hrf-family .gender { width: 16%; }
        .hrf-doc .hrf-family .rel { width: 20%; }
        .hrf-doc .hrf-note {
            font-size: 12px;
            text-align: justify;
            margin: 4px 0 34px;
        }
        .hrf-doc .hrf-sign {
            text-align: right;
            font-size: 12px;
            margin: 0 0 22px;
            padding-right: 4px;
        }
        .hrf-doc .hrf-meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 12px;
        }
        .hrf-doc .hrf-meta td { padding: 2px 0; vertical-align: bottom; border: 0; }
        .hrf-doc .hrf-meta .file-side { white-space: nowrap; }
        .hrf-doc .hrf-meta .file-line {
            display: inline-block;
            min-width: 160px;
            border-bottom: 1px solid #000;
            padding: 0 4px 1px;
            margin-left: 4px;
            font-weight: 400;
            text-align: left;
        }
        .hrf-doc .hrf-meta .place { text-align: right; white-space: nowrap; }
        .hrf-doc .hrf-cert-title {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
            text-transform: uppercase;
            margin: 0 0 8px;
        }
        .hrf-doc .hrf-cert-body {
            font-size: 12px;
            text-align: justify;
            margin: 0 0 34px;
        }
        .hrf-doc .hrf-ad {
            text-align: right;
            font-size: 12px;
            margin: 0 0 18px;
            padding-right: 4px;
        }
        .hrf-doc .hrf-to {
            font-size: 12px;
            font-weight: 700;
            text-decoration: underline;
            margin: 0;
        }
        @media print {
            .hrf-doc { font-size: 12px; }
        }
    </style>
@endonce

<div class="hrf-doc">
    <div class="hrf-wrap">
        <table class="hrf-header">
            <tr>
                <td class="emblem">
                    @if(filled($emblemSrc))
                        <img class="emblem-img" src="{{ $emblemSrc }}" alt="Pakistan Emblem">
                    @endif
                </td>
                <td class="center">
                    <p class="gov">GOVERNMENT OF PAKISTAN</p>
                    <p class="org">NATIONAL VOCATIONAL &amp; TECHNICAL TRAINING COMMISSION</p>
                    <p class="addr">Headquarter, Plot No. 38, Kirthar Road, Sector H-9/4, Islamabad</p>
                    <p class="phone">Phone: 051-9044140 | <span class="url">http://navttc.gov.pk</span></p>
                </td>
                <td class="logo">
                    @if(filled($logoSrc))
                        <img class="logo-img" src="{{ $logoSrc }}" alt="NAVTTC">
                    @endif
                </td>
            </tr>
        </table>

        <div class="hrf-title">Hospital Registration Form</div>

        <p class="hrf-intro">
            I hereby solemnly declare that followings are the members of my family who are wholly dependent upon me and residing with me. The registration of the same may kindly be made for treatment as required vide S.R.O. 842(I)/90 dated 11th August, 1990.
        </p>

        <div class="hrf-master">Master Card</div>

        <table class="hrf-master-table">
            @foreach($masterRows as $row)
                <tr>
                    <td class="label">{{ $row[0] }}</td>
                    <td class="value">{!! filled($row[1]) ? e($row[1]) : '&nbsp;' !!}</td>
                </tr>
            @endforeach
        </table>

        <div class="hrf-section">Detail of Family Members</div>

        <table class="hrf-family">
            <thead>
                <tr>
                    <th class="sr">Sr.No.</th>
                    <th class="name">Name</th>
                    <th class="age">Age<br>(in years)</th>
                    <th class="gender">Gender</th>
                    <th class="rel">Relationship</th>
                </tr>
            </thead>
            <tbody>
                @foreach(($familyMembers ?? []) as $index => $member)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{!! filled($member['name'] ?? null) ? e($member['name']) : '&nbsp;' !!}</td>
                        <td>{!! filled($member['age'] ?? null) ? e($member['age']) : '&nbsp;' !!}</td>
                        <td>{!! filled($member['gender'] ?? null) ? e($member['gender']) : '&nbsp;' !!}</td>
                        <td>{!! filled($member['relationship'] ?? null) ? e($member['relationship']) : '&nbsp;' !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="hrf-note">
            2. If the above information is found to be false, I would rather myself liable to disciplinary action to be taken against me, under the relevant rules.
        </p>

        <div class="hrf-sign">(Signature of Employee)</div>

        <table class="hrf-meta">
            <tr>
                <td class="file-side">
                    F. No. <span class="file-line">{{ filled($fileNumber ?? null) ? $fileNumber : '' }}</span>
                </td>
                <td class="place">Islamabad, the {{ $issuedAtLabel ?? now()->format('j F, Y') }}</td>
            </tr>
        </table>

        <div class="hrf-cert-title">Certificate</div>
        <p class="hrf-cert-body">
            Certified that the information at Sr. No. 1-6 is correct as per official record. He and his family are eligible for free medical facility vide Ministry of Health’s letter No. F.9-34/2007-MF dated 25-05-2008.
        </p>

        <div class="hrf-ad">Assistant Director (Admn-II)</div>
        <p class="hrf-to">The Executive Director, PIMS, FGPC Islamabad.</p>
    </div>
</div>
