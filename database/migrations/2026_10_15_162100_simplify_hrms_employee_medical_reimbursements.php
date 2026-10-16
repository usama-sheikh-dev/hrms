<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Medical reimbursement claims: keep amount / date / nature only.
 * Employee identity lives on hrms_employees (shown in the page header).
 * Rename dateOfSanction → dateOfLatter.
 *
 * Note: do not drop hrms_med_reimb_emp_date_idx — MySQL may use it for the
 * employeeId foreign key. Renaming the date column updates the index in place.
 */
return new class extends Migration
{
    private const TABLE = 'hrms_employee_medical_reimbursements';

    /** @var list<string> */
    private const DROP_COLUMNS = [
        'nameOfEmployee',
        'designation',
        'payScaleGrade',
        'employmentType',
    ];

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        $toDrop = array_values(array_filter(
            self::DROP_COLUMNS,
            fn (string $column): bool => Schema::hasColumn(self::TABLE, $column),
        ));

        if ($toDrop !== []) {
            Schema::table(self::TABLE, function (Blueprint $table) use ($toDrop): void {
                $table->dropColumn($toDrop);
            });
        }

        if (
            Schema::hasColumn(self::TABLE, 'dateOfSanction')
            && ! Schema::hasColumn(self::TABLE, 'dateOfLatter')
        ) {
            $this->renameColumnSafely('dateOfSanction', 'dateOfLatter');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        if (
            Schema::hasColumn(self::TABLE, 'dateOfLatter')
            && ! Schema::hasColumn(self::TABLE, 'dateOfSanction')
        ) {
            $this->renameColumnSafely('dateOfLatter', 'dateOfSanction');
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            if (! Schema::hasColumn(self::TABLE, 'nameOfEmployee')) {
                $table->string('nameOfEmployee', 200)->nullable()->after('employeeId');
            }
            if (! Schema::hasColumn(self::TABLE, 'designation')) {
                $table->string('designation', 255)->nullable()->after('nameOfEmployee');
            }
            if (! Schema::hasColumn(self::TABLE, 'payScaleGrade')) {
                $table->string('payScaleGrade', 100)->nullable()->after('designation');
            }
            if (! Schema::hasColumn(self::TABLE, 'employmentType')) {
                $table->string('employmentType', 100)->nullable()->after('payScaleGrade');
            }
        });
    }

    private function renameColumnSafely(string $from, string $to): void
    {
        try {
            Schema::table(self::TABLE, function (Blueprint $table) use ($from, $to): void {
                $table->renameColumn($from, $to);
            });
        } catch (\Throwable $e) {
            $quotedFrom = '`'.str_replace('`', '``', $from).'`';
            $quotedTo = '`'.str_replace('`', '``', $to).'`';
            $type = $this->mysqlColumnTypeDefinition($from);
            if ($type === null) {
                throw $e;
            }
            DB::statement('ALTER TABLE `'.self::TABLE."` CHANGE {$quotedFrom} {$quotedTo} {$type}");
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
            [self::TABLE, $column]
        );

        if ($row === null) {
            return null;
        }

        $definition = (string) $row->COLUMN_TYPE;
        $definition .= strtoupper((string) $row->IS_NULLABLE) === 'YES' ? ' NULL' : ' NOT NULL';

        if ($row->COLUMN_DEFAULT !== null) {
            $definition .= ' DEFAULT '.var_export($row->COLUMN_DEFAULT, true);
        }

        $extra = trim((string) $row->EXTRA);
        if ($extra !== '') {
            $definition .= ' '.$extra;
        }

        return $definition;
    }
};
