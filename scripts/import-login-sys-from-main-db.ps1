<#
.SYNOPSIS
  Copies login + sys_* from the main AMS database into navttc_hrms_standalone.

  Use this AFTER you already imported database/schema/navttc_hrms_standalone.sql
  (that file intentionally does not include login/sys_* — they come from your live HRMS DB).

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\scripts\import-login-sys-from-main-db.ps1 -SourceDatabase hrms
#>

param(
    [string] $MysqlBin = "D:\xamp\mysql\bin",
    [string] $SourceDatabase = "hrms",
    [string] $TargetDatabase = "navttc_hrms_standalone",
    [string] $MysqlUser = "root",
    [string] $MysqlPassword = ""
)

$ErrorActionPreference = "Stop"
$mysql = Join-Path $MysqlBin "mysql.exe"
$mysqldump = Join-Path $MysqlBin "mysqldump.exe"

$AuthTables = @(
    "sys_systems",
    "sys_roles",
    "sys_permissions",
    "sys_role_permissions",
    "login",
    "sys_user_roles",
    "sys_user_permissions"
)

Write-Host "Importing $($AuthTables -join ', ') from ${SourceDatabase} -> ${TargetDatabase} ..." -ForegroundColor Cyan

& $mysqldump -u $MysqlUser $(if ($MysqlPassword) { "-p$MysqlPassword" }) `
    --single-transaction --quick --set-charset --default-character-set=utf8mb4 `
    --routines=0 --triggers=0 `
    $SourceDatabase @AuthTables |
    & $mysql -u $MysqlUser $(if ($MysqlPassword) { "-p$MysqlPassword" }) --default-character-set=utf8mb4 $TargetDatabase

Write-Host "Done." -ForegroundColor Green
