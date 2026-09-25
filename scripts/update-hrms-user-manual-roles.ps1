# Expand NAVTTC HRMS User Manual with per-role guidance (preserve Word formatting)
$ErrorActionPreference = 'Stop'

$source = 'C:\Users\Salman Khan\Downloads\NAVTTC-HRMS-User-Manual.docx'
$backup = 'C:\Users\Salman Khan\Downloads\NAVTTC-HRMS-User-Manual.backup.docx'
$output = $source

if (-not (Test-Path $source)) {
    throw "Source file not found: $source"
}

Copy-Item -Path $source -Destination $backup -Force

$roleSection = @'

3.1  Administrator (Admin)
The Administrator role has full access to the HRMS. Admins can create and maintain the organogram, manage all employees regardless of employment type, record and approve attendance and leave, configure settings lists, publish job postings, run all reports, and perform every action in the Employee More menu.

Typical Admin tasks include: creating employees and org units; importing attendance; approving leave; maintaining designations and projects under Settings; exporting workforce, attendance, and leave reports; and disabling or reactivating employee accounts.

3.2  Director General
The Director General role (HRMS Director) is intended for senior oversight. Directors can view operational data across the organisation, open reports and export results, and access Settings for reference and maintenance where permitted. File download from stored documents may be restricted compared with Admin.

Directors see the same broad sidebar as Admin for workforce, attendance, leave, reports, and knowledge hub, but day-to-day data entry is usually performed by Admin or Assistant Director staff. Directors should use Dashboard and Reports for monitoring rather than routine transaction entry.

3.3  Assistant Director I (AD-I)
AD-I manages employees in the following employment types only: Regular, Deputation, Resource Person, and Contract (SPPS). The employee list and reports are filtered accordingly.

AD-I does not see Attendance or Leave Management in the sidebar. AD-I can use Employee records and the More actions that apply to their staff, including Hospital Registration Form. House Requisition and Medical Reimbursement appear only if explicitly granted to the account.

Typical AD-I tasks: search and update employee records within the allowed employment types; record posting, transfer, deputation, extension, service records, and disciplinary actions; generate Hospital Registration Form; run hierarchy-scoped reports.

3.4  Assistant Director II (AD-II)
AD-II manages employees in Short Term and Contract (PSDP) employment types. AD-II can access Attendance and Leave Management from the sidebar but cannot approve leave requests.

AD-II can record House Requisition and Medical Reimbursement from Employee More actions, and can use Hospital Registration Form. Organization, Job postings, and Settings are not shown in the AD-II sidebar.

Typical AD-II tasks: maintain short-term and PSDP employee records; enter and review attendance; create leave on behalf of staff; record house and medical claims; export filtered reports.

3.5  Employee (Self-Service / ESS)
The Employee role is for staff who sign in to view their own information only. ESS users must be linked to an active HRMS employee record.

The ESS sidebar contains Dashboard, My Leave, My Attendance, and Knowledge Hub. Employees cannot open the admin employee list, org structure, reports hub, or settings. They submit leave requests for their own record and read published knowledge articles.

Typical ESS tasks: view personal dashboard; submit and track leave; review own attendance; read Knowledge Hub articles; change password from the profile menu.

3.6  Module access by role
Use the table below when you are unsure whether a menu should appear for your account. If a module is marked No, contact your system administrator rather than expecting it in the sidebar.

Module / action | Admin | Director General | AD-I | AD-II | Employee (ESS)
Dashboard | Yes | Yes | Yes | Yes | Yes (own view)
Organization | Yes | Yes | No | No | No
Employees | Yes | Yes | Yes (filtered types) | Yes (filtered types) | No
Employee More actions | Yes | Yes | Yes (as permitted) | Yes (as permitted) | No
Attendance (admin) | Yes | Yes | No | Yes | No
Leave Management (admin) | Yes | Yes | No | Yes (no approve) | No
My Attendance / My Leave | No | No | No | No | Yes
Job postings | Yes | Yes | No | No | No
Knowledge Hub (manage) | Yes | Yes | Read/manage as granted | Read/manage as granted | Read only
Sanctioned Strength | Yes | Yes | As granted | As granted | No
Reports | Yes | Yes | Yes (scoped) | Yes (scoped) | No
Settings | Yes | Yes | No | No | No
Hospital Registration Form | Yes | No | Yes | Yes | No
House / Medical (More menu) | Yes | As granted | As granted | Yes | No

Note   Director General access follows the HRMS Director role. Some actions depend on permissions seeded for your account; the table shows the standard portal layout.

'@

$sectionNotes = @{
    '5.  Organization' = 'Access: Administrator and Director General. AD-I, AD-II, and Employee roles do not see Organization in the sidebar.'
    '6.  Employees' = 'Access: Administrator, Director General, AD-I, and AD-II (employee list filtered by employment type for AD roles). Employee (ESS) users manage their own profile only via Profile, not this module.'
    '8.  Attendance' = 'Access: Administrator, Director General, and AD-II. AD-I and Employee (ESS) do not use this admin attendance module; ESS staff use My Attendance instead.'
    '9.  Leave Management' = 'Access: Administrator, Director General, and AD-II. AD-II can create leave but cannot approve it. AD-I and Employee (ESS) use other menus (ESS uses My Leave).'
    '10.  Job Postings' = 'Access: Administrator and Director General only.'
    '12.  Sanctioned Strength' = 'Access: Administrator and Director General (and other ops roles when granted Reports/Insights access). Not available to Employee (ESS).'
    '13.  Reports' = 'Access: Administrator, Director General, AD-I, and AD-II (results scoped by role). Employee (ESS) has no access to the Reports hub.'
    '14.  Settings' = 'Access: Administrator and Director General only. AD-I, AD-II, and Employee (ESS) do not see Settings.'
}

function Set-StyleSafe {
    param($Range, [string]$StyleName)
    try {
        $Range.set_Style($StyleName) | Out-Null
    } catch {
        # keep existing style if named style missing
    }
}

$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0

try {
    $doc = $word.Documents.Open($source, $false, $false)

    # Title page role list
    $find = $doc.Content.Find
    $find.ClearFormatting()
    $find.Replacement.ClearFormatting()
    $find.Execute(
        'Admin · Director · AD-I · AD-II · Employee (Self-Service)',
        $false, $true, $false, $false, $false, $true, 1, $false,
        'Admin · Director General · AD-I · AD-II · Employee (ESS)',
        2
    ) | Out-Null

    # Section 3 summary table — Director row label only (avoid org-level "Directors")
    $find.Execute(
        "Director`r`nOperational view with reporting and export access",
        $false, $true, $false, $false, $false, $true, 1, $false,
        "Director General`r`nOperational view with reporting and export access",
        2
    ) | Out-Null

    # Insert detailed role sections before Section 4
    $search = $doc.Content
    $found = $search.Find.Execute('4.  Dashboard', $false, $true, $false, $false, $false, $true, 1, $false, '', 0)
    if (-not $found) {
        throw 'Could not find anchor: 4.  Dashboard'
    }

    $insertRange = $doc.Range($search.Start, $search.Start)
    $insertRange.InsertBefore("`r`n$roleSection`r`n")

    # Style inserted headings (Heading 2 for 3.x titles)
    foreach ($heading in @(
        '3.1  Administrator (Admin)',
        '3.2  Director General',
        '3.3  Assistant Director I (AD-I)',
        '3.4  Assistant Director II (AD-II)',
        '3.5  Employee (Self-Service / ESS)',
        '3.6  Module access by role'
    )) {
        $hFind = $doc.Content.Find
        if ($hFind.Execute($heading, $false, $true, $false, $false, $false, $true, 1, $false, '', 0)) {
            Set-StyleSafe $doc.Range($hFind.Parent.Start, $hFind.Parent.End) 'Heading 2'
        }
    }

    # Add Access notes after major section headings
    foreach ($entry in $sectionNotes.GetEnumerator()) {
        $heading = $entry.Key
        $noteText = "Access by role: $($entry.Value)"
        $hFind = $doc.Content.Find
        if ($hFind.Execute($heading, $false, $true, $false, $false, $false, $true, 1, $false, '', 0)) {
            $para = $doc.Range($hFind.Parent.End, $hFind.Parent.End)
            $para.InsertAfter("`r`n$noteText`r`n")
            Set-StyleSafe $doc.Range($para.Start, $para.End) 'Normal'
        }
    }

    # Figure caption rename for Director sidebar if present
    $find.Execute('Figure 3.1 — Admin sidebar navigation', $false, $true, $false, $false, $false, $true, 1, $false, 'Figure 3.1 — Administrator sidebar navigation', 2) | Out-Null

    $doc.SaveAs([ref]$output)
    $doc.Close($false)
    Write-Host "Updated manual saved: $output"
    Write-Host "Backup created: $backup"
}
finally {
    $word.Quit()
    [System.Runtime.Interopservices.Marshal]::ReleaseComObject($word) | Out-Null
    [GC]::Collect()
    [GC]::WaitForPendingFinalizers()
}
