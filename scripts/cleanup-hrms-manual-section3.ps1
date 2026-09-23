# Delete paragraphs backwards from Section 4 intro to after SS-089
$ErrorActionPreference = 'Stop'
$output = 'C:\Users\Salman Khan\Downloads\NAVTTC-HRMS-User-Manual-By-Role.docx'

$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0

try {
    $doc = $word.Documents.Open($output, $false, $false)

    $doc.Content.Find.Execute(
        'Admin · Director · AD-I · AD-II · Employee (Self-Service)',
        $false, $true, $false, $false, $false, $true, 1, $false,
        'Admin · Director General · AD-I · AD-II · Employee (ESS)',
        2
    ) | Out-Null

    $ssFind = $doc.Content.Find
    $ssFind.Execute('SS-089', $false, $true, $false, $false, $false, $true, 1, $false, '', 0) | Out-Null
    $afterSs = $ssFind.Parent.End

    $bodyFind = $doc.Content.Find
    $bodyFind.Execute('The dashboard is the first page', $false, $true, $false, $false, $false, $true, 1, $false, '', 0) | Out-Null
    $current = $bodyFind.Parent.Previous()

    $deleted = 0
    $guard = 0
    while ($guard -lt 80 -and $current) {
        $guard++
        if ($current.End -le $afterSs) { break }
        $prev = $current.Previous()
        try {
            $current.Delete()
            $deleted++
        } catch {
            # skip undeletable field/image paragraph
        }
        $current = $prev
    }

    Write-Host "Deleted $deleted paragraphs before Section 4 body"
    $doc.Save()
    $doc.Close($false)
}
finally {
    $word.Quit()
    [System.Runtime.Interopservices.Marshal]::ReleaseComObject($word) | Out-Null
}
