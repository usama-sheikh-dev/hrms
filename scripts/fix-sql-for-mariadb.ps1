<#
.SYNOPSIS
  Replaces MySQL 8-only utf8mb4_0900_* collations with utf8mb4_unicode_ci for MariaDB / MySQL < 8.

.EXAMPLE
  .\scripts\fix-sql-for-mariadb.ps1 -SqlPath "C:\Users\Me\Downloads\dump.sql"
#>
param(
    [Parameter(Mandatory = $true)]
    [string] $SqlPath
)

if (-not (Test-Path $SqlPath)) {
    Write-Error "File not found: $SqlPath"
    exit 1
}

$utf8 = New-Object System.Text.UTF8Encoding $false
$text = [System.IO.File]::ReadAllText($SqlPath)
$replacements = @{
    'utf8mb4_0900_ai_ci' = 'utf8mb4_unicode_ci'
    'utf8mb4_0900_as_ci' = 'utf8mb4_unicode_ci'
    'utf8mb4_0900_as_cs' = 'utf8mb4_unicode_ci'
    'utf8mb4_0900_bin'   = 'utf8mb4_bin'
}
$new = $text
foreach ($kv in $replacements.GetEnumerator()) {
    $new = $new.Replace($kv.Key, $kv.Value)
}
if ($new -eq $text) {
    Write-Host "No MySQL 8 (0900) collations found — nothing to change."
    exit 0
}
$bak = "$SqlPath.mysql8-backup"
if (-not (Test-Path $bak)) {
    Copy-Item -LiteralPath $SqlPath -Destination $bak
    Write-Host "Backup saved: $bak"
}
[System.IO.File]::WriteAllText($SqlPath, $new, $utf8)
Write-Host "Updated: $SqlPath"
