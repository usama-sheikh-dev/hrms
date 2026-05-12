<#
.SYNOPSIS
  Builds a fully isolated `navttc_hrms_standalone` database:
    1) Applies database/schema/navttc_hrms_standalone.sql (HR module + lookups + ERD tables).
    2) Imports auth/RBAC tables copied from your main AMS database (login + sys_*).

  After this, set .env DB_DATABASE=navttc_hrms_standalone (single database; no dual connections).

.NOTES
  Table order for mysqldump matters when foreign keys exist. Adjust $AuthTables if your schema differs.
  If phpMyAdmin is easier: export the same tables from the source DB and import into the target after step 1.
#>

param(
    [string] $MysqlBin = "D:\xamp\mysql\bin",
    [string] $SourceDatabase = "hrms",
    [string] $TargetDatabase = "navttc_hrms_standalone",
    [string] $MysqlUser = "root",
    [string] $MysqlPassword = "",
    [string] $ProjectRoot = (Split-Path $PSScriptRoot -Parent)
)

$ErrorActionPreference = "Stop"

$mysql = Join-Path $MysqlBin "mysql.exe"
$mysqldump = Join-Path $MysqlBin "mysqldump.exe"
$schemaSql = Join-Path $ProjectRoot "database\schema\navttc_hrms_standalone.sql"

if (-not (Test-Path $mysql)) { throw "mysql.exe not found: $mysql" }
if (-not (Test-Path $mysqldump)) { throw "mysqldump.exe not found: $mysqldump" }
if (-not (Test-Path $schemaSql)) { throw "Schema SQL missing: $schemaSql" }

# FK-safe order for RBAC (sys_user_* reference login + sys_*).
$AuthTables = @(
    "sys_systems",
    "sys_roles",
    "sys_permissions",
    "sys_role_permissions",
    "login",
    "sys_user_roles",
    "sys_user_permissions"
)

Write-Host "=== 1/2 Applying HR schema: $schemaSql -> $TargetDatabase ===" -ForegroundColor Cyan
Get-Content -LiteralPath $schemaSql -Raw -Encoding UTF8 | & $mysql -u $MysqlUser $(if ($MysqlPassword) { "-p$MysqlPassword" }) --default-character-set=utf8mb4

Write-Host "=== 2/2 Importing auth/RBAC from ${SourceDatabase}: $($AuthTables -join ', ') ===" -ForegroundColor Cyan
& $mysqldump -u $MysqlUser $(if ($MysqlPassword) { "-p$MysqlPassword" }) `
    --single-transaction --quick --set-charset --default-character-set=utf8mb4 `
    --routines=0 --triggers=0 `
    $SourceDatabase @AuthTables |
    & $mysql -u $MysqlUser $(if ($MysqlPassword) { "-p$MysqlPassword" }) --default-character-set=utf8mb4 $TargetDatabase

Write-Host "Done. Set DB_DATABASE=$TargetDatabase in .env and run: php artisan config:clear" -ForegroundColor Green
