<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Align hrms_employee_medical_reimbursements columns with Medical Reimbursement spreadsheet field names (camelCase).
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const RENAMES = [
        'designationSnapshot' => 'designation',
        'payScaleSnapshot' => 'payScaleGrade',
        'employmentTypeSnapshot' => 'employmentType',
        'budgetAllocated' => 'budgetAllocatedForTheFy',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_medical_reimbursements')) {
            return;
        }

        Schema::table('hrms_employee_medical_reimbursements', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_medical_reimbursements', 'nameOfEmployee')) {
                $table->string('nameOfEmployee', 200)->nullable()->after('employeeId');
            }
        });

        foreach (self::RENAMES as $from => $to) {
            if (
                Schema::hasColumn('hrms_employee_medical_reimbursements', $from)
                && ! Schema::hasColumn('hrms_employee_medical_reimbursements', $to)
            ) {
                $this->renameColumnSafely($from, $to);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_medical_reimbursements')) {
            return;
        }

        foreach (array_flip(self::RENAMES) as $from => $to) {
            if (
                Schema::hasColumn('hrms_employee_medical_reimbursements', $from)
                && ! Schema::hasColumn('hrms_employee_medical_reimbursements', $to)
            ) {
                $this->renameColumnSafely($from, $to);
            }
        }

        if (Schema::hasColumn('hrms_employee_medical_reimbursements', 'nameOfEmployee')) {
            Schema::table('hrms_employee_medical_reimbursements', function (Blueprint $table): void {
                $table->dropColumn('nameOfEmployee');
            });
        }
    }

    private function renameColumnSafely(string $from, string $to): void
    {
        try {
            Schema::table('hrms_employee_medical_reimbursements', function (Blueprint $table) use ($from, $to): void {
                $table->renameColumn($from, $to);
            });
        } catch (\Throwable $e) {
            $quotedFrom = '`'.str_replace('`', '``', $from).'`';
            $quotedTo = '`'.str_replace('`', '``', $to).'`';
            $type = $this->mysqlColumnTypeDefinition($from);
            if ($type === null) {
                throw $e;
            }
            DB::statement("ALTER TABLE `hrms_employee_medical_reimbursements` CHANGE {$quotedFrom} {$quotedTo} {$type}");
        }
    }

    private function mysqlColumnTypeDefinition(string $column): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?',
            ['hrms_employee_medical_reimbursements', $column]
        );

        if ($row === null) {
            return null;
        }

        $definition = (string) $row->COLUMN_TYPE;
        $definition .= strtoupper((string) $row->IS_NULLABLE) === 'YES' ? ' NULL' : ' NOT NULL';

        if ($row->COLUMN_DEFAULT !== null) {
            $default = (string) $row->COLUMN_DEFAULT;
            $definition .= ' DEFAULT '.($this->isNumericDefault($default) ? $default : DB::getPdo()->quote($default));
        }

        $extra = trim((string) ($row->EXTRA ?? ''));
        if ($extra !== '') {
            $definition .= ' '.$extra;
        }

        return $definition;
    }

    private function isNumericDefault(string $default): bool
    {
        return is_numeric($default)
            || in_array(strtoupper($default), ['CURRENT_TIMESTAMP', 'CURRENT_TIMESTAMP()', 'NULL'], true);
    }
};
