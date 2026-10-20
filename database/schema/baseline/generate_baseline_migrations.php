<?php

/**
 * One-off generator: splits mysql-schema-raw.sql into one Laravel migration per table.
 * Usage: php database/schema/baseline/generate_baseline_migrations.php
 *
 * Does NOT run migrations.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$rawPath = __DIR__.'/mysql-schema-raw.sql';
$migrationsPath = $root.'/database/migrations';
$archivePath = $root.'/database/migrations_archive_pre_baseline_'.date('Ymd_His');

if (! is_file($rawPath)) {
    fwrite(STDERR, "Missing {$rawPath}\n");
    exit(1);
}

$raw = file_get_contents($rawPath);
if ($raw === false || trim($raw) === '') {
    fwrite(STDERR, "Empty schema dump\n");
    exit(1);
}

// Normalize line endings / BOM
$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
$raw = str_replace("\r\n", "\n", $raw);

/** @var array<string, string> $creates table => CREATE TABLE SQL (no trailing semicolon required) */
$creates = [];

if (! preg_match_all('/CREATE TABLE `([^`]+)`\s*\((.*?)\)\s*ENGINE=[^;]+;/s', $raw, $matches, PREG_SET_ORDER)) {
    fwrite(STDERR, "No CREATE TABLE statements found\n");
    exit(1);
}

foreach ($matches as $match) {
    $table = $match[1];
    $sql = rtrim($match[0], "; \t\n\r");
    // Fresh installs should start AI at 1
    $sql = preg_replace('/\s*AUTO_INCREMENT=\d+/i', '', $sql) ?? $sql;
    $creates[$table] = $sql;
}

/** Preferred FK-safe-ish order (FK checks disabled anyway). */
$order = [
    // Laravel / support
    'password_reset_tokens',
    'jobs',
    'failed_jobs',
    'email_activity_logs',
    // Geo refs
    'tbl_ref_province',
    'tbl_ref_district',
    // Independent catalogs
    'hrms_offices',
    'hrms_employee_types',
    'hrms_org_types',
    'hrms_org_departements',
    'hrms_quotas',
    'hrms_qualifications',
    'hrms_relationship',
    'hrms_inactive_reasons',
    'hrms_leave_types',
    'hrms_attendance_types',
    'hrms_charge_types',
    'hrms_death_cause',
    'hrms_penalty_types',
    'hrms_penalties',
    'hrms_accommodation_types',
    'hrms_accommodation_allotted_by',
    'hrms_hiring_types',
    'hrms_job_appointment_modes',
    'hrms_job_experience_levels',
    'hrms_knowledge_articles_categories',
    'hrms_projects',
    'hrms_pay_scales',
    // Org tiers
    'hrms_org_heads',
    'hrms_org_regional_offices',
    'hrms_org_sub_offices',
    'hrms_org_wings',
    'hrms_org_directors',
    'hrms_org_deputy_directors',
    'hrms_org_assistant_directors',
    'hrms_org_units',
    'hrms_org_unit_tier_map',
    // Designations / SS
    'hrms_designations',
    'hrms_designation_employee_types',
    'hrms_sanctioned_strengths',
    'hrms_sanctioned_strength_allocations',
    'hrms_sanctioned_strength_footnotes',
    'hrms_posts',
    // Employees
    'hrms_employees',
    'hrms_employee_regular',
    'hrms_employee_deputation_in',
    'hrms_employee_contract_spps',
    'hrms_employee_contract_psdp',
    'hrms_employee_resource_person',
    'hrms_employee_short_term',
    'hrms_employee_extensions',
    'hrms_employee_postings',
    'hrms_employee_documents',
    'hrms_employee_educations',
    'hrms_employee_education_specializations',
    'hrms_employee_education_technical_qualifications',
    'hrms_employee_family_members',
    'hrms_employee_trainings',
    'hrms_employee_service_records',
    'hrms_employee_disciplinary_actions',
    'hrms_employee_charges',
    'hrms_employee_death_cases',
    'hrms_employee_house_requisitions',
    'hrms_employee_medical_reimbursements',
    'hrms_deputation_out',
    'hrms_period_expiry_notification_logs',
    // Leave / attendance / jobs / knowledge / budgets
    'hrms_leave_balances',
    'hrms_leave_requests',
    'hrms_attendance',
    'hrms_jobs',
    'hrms_knowledge_articles',
    'hrms_budgets',
    'hrms_budget_reappropriations',
];

$missingFromOrder = array_values(array_diff(array_keys($creates), $order));
$orderedTables = array_values(array_filter($order, static fn (string $t): bool => isset($creates[$t])));
$orderedTables = array_merge($orderedTables, $missingFromOrder);

if ($missingFromOrder !== []) {
    fwrite(STDOUT, 'Note: tables not in preferred order appended: '.implode(', ', $missingFromOrder)."\n");
}

$extraInDump = array_diff(array_keys($creates), $orderedTables);
if ($extraInDump !== []) {
    fwrite(STDERR, 'Unexpected: '.implode(', ', $extraInDump)."\n");
    exit(1);
}

// Archive existing migrations
if (! is_dir($migrationsPath)) {
    fwrite(STDERR, "Missing migrations directory\n");
    exit(1);
}

$existing = glob($migrationsPath.'/*.php') ?: [];
if ($existing !== []) {
    if (! mkdir($archivePath, 0777, true) && ! is_dir($archivePath)) {
        fwrite(STDERR, "Could not create archive {$archivePath}\n");
        exit(1);
    }
    foreach ($existing as $file) {
        $dest = $archivePath.'/'.basename($file);
        if (! rename($file, $dest)) {
            fwrite(STDERR, "Failed to archive {$file}\n");
            exit(1);
        }
    }
    fwrite(STDOUT, 'Archived '.count($existing)." migrations → {$archivePath}\n");
}

$baseTs = new DateTimeImmutable('2026-10-19 20:00:00');
$written = 0;

foreach ($orderedTables as $index => $table) {
    $ts = $baseTs->modify("+{$index} seconds")->format('Y_m_d_His');
    $classSuffix = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $table)));
    $methodName = 'create_'.$table.'_table';
    $fileName = "{$ts}_{$methodName}.php";
    $createSql = $creates[$table];

    // Escape for single-quoted PHP nowdoc-like string via var_export
    $sqlExport = var_export($createSql, true);

    $contents = <<<PHP
<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

/**
 * Baseline final schema for `{$table}` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('{$table}')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement({$sqlExport});
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};

PHP;

    $path = $migrationsPath.'/'.$fileName;
    if (file_put_contents($path, $contents) === false) {
        fwrite(STDERR, "Failed writing {$path}\n");
        exit(1);
    }
    $written++;
}

fwrite(STDOUT, "Wrote {$written} baseline migrations to {$migrationsPath}\n");
fwrite(STDOUT, "Done. Do not forget: login/sys_* tables are NOT included (shared platform).\n");
