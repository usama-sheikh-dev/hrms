# Clean single-pass Section 3 role restructure on fresh backup copy
$ErrorActionPreference = 'Stop'
$output = 'C:\Users\Salman Khan\Downloads\NAVTTC-HRMS-User-Manual-By-Role.docx'
$backup = 'C:\Users\Salman Khan\Downloads\NAVTTC-HRMS-User-Manual.backup.docx'
Copy-Item $backup $output -Force

$roleBody = @'
This section lists every HRMS module and action available to each role. Refer to Sections 4–18 for step-by-step instructions.

For Admin Role

Overview
• Dashboard — full organisation KPIs, charts, and filters
• Organization — Head, Wings, Directors, Deputy Directors, Assistant Directors

Workforce
• Employee — all employment types; create, view, edit, disable, reactivate
• Employee More actions (all): Posting; Service Records; Extension; Transfer; Deputation; Disciplinary; Education; Training; Documents; House Requisition; Medical Reimbursement; Hospital Registration Form; Death Case
• Attendance — Daily/Monthly; create/edit; import; export
• Leave Management — create; approve; reject; cancel

Talent and Learning
• Job postings
• Knowledge Hub — create and publish articles

Insights and Tools
• Sanctioned Strength
• Reports — Employee, Attendance, Leave (export Excel)
• Settings — PSDP Projects, Short Term Projects, Designations, Accommodation Types, Quotas, Budget Settings

Account: Profile, Change Password, Logout
Email notifications: see Section 16

[Screenshot: Admin sidebar — SS-007]


For Director General Role

Overview: Dashboard; Organization (as permitted)
Workforce: Employee (all types); Employee More actions; Attendance; Leave Management (approve if granted)
Talent and Learning: Job postings; Knowledge Hub
Insights and Tools: Sanctioned Strength; Reports; Settings
Not available: Hospital Registration Form
Account: Profile, Change Password, Logout

[Screenshot: Director General sidebar]


For AD-I Role (Assistant Director I)

Employment types managed: Regular, Deputation, Resource Person, Contract (SPPS)

Overview: Dashboard (scoped KPIs)
Workforce: Employee (filtered types); Employee More actions including Hospital Registration Form
Not in sidebar: Attendance; Leave Management; Organization; Job postings; Settings
Insights and Tools: Sanctioned Strength; Reports (scoped)
Talent and Learning: Knowledge Hub (as granted)
Account: Profile, Change Password, Logout

[Screenshot: AD-I sidebar — SS-087]


For AD-II Role (Assistant Director II)

Employment types managed: Short Term, Contract (PSDP)

Overview: Dashboard
Workforce: Employee (filtered types); Employee More actions including House Requisition, Medical Reimbursement, Hospital Registration Form
• Attendance — Daily/Monthly; create/edit; import; export
• Leave Management — create/view only (cannot approve)
Not in sidebar: Organization; Job postings; Settings
Insights and Tools: Sanctioned Strength; Reports (scoped)
Talent and Learning: Knowledge Hub (as granted)
Account: Profile, Change Password, Logout

[Screenshot: AD-II sidebar — SS-088]


For Employee Role (Self-Service / ESS)

Self-service menu:
• Dashboard — personal summary
• Leave (My Leave) — view and submit own leave
• Attendance (My Attendance) — own Daily/Monthly attendance
• Knowledge Hub — read articles only

Account: Profile, Change Password, Logout, Forgot Password
Not available: Employee admin list, Organization, Reports, Settings, Job postings, Employee More actions
Email notifications: when HR updates your record (Section 16)

[Screenshot: ESS sidebar — SS-089]

'@

function Set-StyleSafe($Range, [string]$StyleName) {
    try { $Range.set_Style($StyleName) | Out-Null } catch { }
}

$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0

try {
    $doc = $word.Documents.Open($output, $false, $false)

    $doc.Content.Find.Execute('3.  Roles and Menus', $false, $true, $false, $false, $false, $true, 1, $false, '3.  User Guide by Role', 2) | Out-Null
    $doc.Content.Find.Execute('Admin · Director · AD-I · AD-II · Employee (Self-Service)', $false, $true, $false, $false, $false, $true, 1, $false, 'Admin · Director General · AD-I · AD-II · Employee (ESS)', 2) | Out-Null

    $startFind = $doc.Content.Find
    if (-not $startFind.Execute('Access to the HRMS is controlled by role', $false, $true, $false, $false, $false, $true, 1, $false, '', 0)) {
        throw 'Start anchor not found'
    }
    $startPos = $startFind.Parent.Start

    $endFind = $doc.Content.Find
    if (-not $endFind.Execute('Figure 3.4', $false, $true, $false, $false, $false, $true, 1, $false, '', 0)) {
        throw 'Figure 3.4 anchor not found'
    }
    $endPos = $endFind.Parent.End

    $rng = $doc.Range($startPos, $endPos)
    $rng.Text = $roleBody

    foreach ($h in @('For Admin Role','For Director General Role','For AD-I Role (Assistant Director I)','For AD-II Role (Assistant Director II)','For Employee Role (Self-Service / ESS)')) {
        $hf = $doc.Content.Find
        if ($hf.Execute($h, $false, $true, $false, $false, $false, $true, 1, $false, '', 0)) {
            Set-StyleSafe $doc.Range($hf.Parent.Start, $hf.Parent.End) 'Heading 2'
        }
    }

    $doc.Save()
    $doc.Close($false)
    Write-Host "Saved clean role manual: $output"
}
finally {
    $word.Quit()
    [System.Runtime.Interopservices.Marshal]::ReleaseComObject($word) | Out-Null
}
