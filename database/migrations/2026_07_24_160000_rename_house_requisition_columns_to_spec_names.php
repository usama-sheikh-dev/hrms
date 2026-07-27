<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Align hrms_employee_house_requisitions columns with House Requisition spreadsheet field names (camelCase).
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
        'remainingServicePeriod' => 'remainingPeriodOfDeputationService',
        'accommodationType' => 'typeOfAccommodation',
        'allottedBy' => 'accommodationAllottedBy',
        'allottedAddress' => 'allottedAccommodationAddress',
        'standardRentRate' => 'standardRentRatePerMonth',
        'paidFrom' => 'paidFromDate',
        'paidTo' => 'paidToDate',
        'ownerName' => 'nameOfOwner',
        'hiredAddress' => 'hiredHouseAddress',
        'leasePeriodYears' => 'periodOfLeaseAgreementYears',
        'leaseStartDate' => 'startDateOfLeaseAgreement',
        'leaseEndDate' => 'endDateOfLeaseAgreement',
        'hiringPaidFrom' => 'hiringPaidFromDate',
        'hiringPaidTo' => 'hiringPaidToDate',
        'amountPaidForPeriod' => 'amountPaidForThePeriod',
        'budgetAllocated' => 'budgetAllocatedForTheFy',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        Schema::table('hrms_employee_house_requisitions', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_house_requisitions', 'nameOfEmployee')) {
                $table->string('nameOfEmployee', 200)->nullable()->after('employeeId');
            }
        });

        foreach (self::RENAMES as $from => $to) {
            if (
                Schema::hasColumn('hrms_employee_house_requisitions', $from)
                && ! Schema::hasColumn('hrms_employee_house_requisitions', $to)
            ) {
                $this->renameColumnSafely($from, $to);
            }
        }

        // MySQL updates composite index column names on CHANGE/renameColumn.
        // Only recreate when the index still references the old column name.
        $this->refreshAccommodationTypeIndexIfNeeded();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        foreach (array_flip(self::RENAMES) as $from => $to) {
            if (
                Schema::hasColumn('hrms_employee_house_requisitions', $from)
                && ! Schema::hasColumn('hrms_employee_house_requisitions', $to)
            ) {
                $this->renameColumnSafely($from, $to);
            }
        }

        if (Schema::hasColumn('hrms_employee_house_requisitions', 'nameOfEmployee')) {
            Schema::table('hrms_employee_house_requisitions', function (Blueprint $table): void {
                $table->dropColumn('nameOfEmployee');
            });
        }
    }

    private function renameColumnSafely(string $from, string $to): void
    {
        try {
            Schema::table('hrms_employee_house_requisitions', function (Blueprint $table) use ($from, $to): void {
                $table->renameColumn($from, $to);
            });
        } catch (\Throwable $e) {
            // Fallback when doctrine/dbal is missing or renameColumn fails.
            $quotedFrom = '`'.str_replace('`', '``', $from).'`';
            $quotedTo = '`'.str_replace('`', '``', $to).'`';
            $type = $this->mysqlColumnTypeDefinition($from);
            if ($type === null) {
                throw $e;
            }
            DB::statement("ALTER TABLE `hrms_employee_house_requisitions` CHANGE {$quotedFrom} {$quotedTo} {$type}");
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
            ['hrms_employee_house_requisitions', $column]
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

    private function refreshAccommodationTypeIndexIfNeeded(): void
    {
        if (! Schema::hasColumn('hrms_employee_house_requisitions', 'typeOfAccommodation')) {
            return;
        }

        $indexRows = DB::select(
            'SHOW INDEX FROM `hrms_employee_house_requisitions` WHERE Key_name = ?',
            ['hrms_house_req_emp_type_idx']
        );

        $columns = [];
        foreach ($indexRows as $row) {
            $columns[(int) $row->Seq_in_index] = (string) $row->Column_name;
        }
        ksort($columns);

        if (array_values($columns) === ['employeeId', 'typeOfAccommodation']) {
            return;
        }

        // FK may rely on this composite index — add a dedicated employeeId index first.
        $employeeIndexes = DB::select(
            'SHOW INDEX FROM `hrms_employee_house_requisitions` WHERE Column_name = ? AND Seq_in_index = 1',
            ['employeeId']
        );
        $hasSingleColumnEmployeeIndex = false;
        foreach ($employeeIndexes as $index) {
            $parts = DB::select(
                'SHOW INDEX FROM `hrms_employee_house_requisitions` WHERE Key_name = ?',
                [$index->Key_name]
            );
            if (count($parts) === 1) {
                $hasSingleColumnEmployeeIndex = true;
                break;
            }
        }

        if (! $hasSingleColumnEmployeeIndex) {
            Schema::table('hrms_employee_house_requisitions', function (Blueprint $table): void {
                $table->index('employeeId', 'hrms_house_req_employee_id_idx');
            });
        }

        Schema::table('hrms_employee_house_requisitions', function (Blueprint $table): void {
            try {
                $table->dropIndex('hrms_house_req_emp_type_idx');
            } catch (\Throwable) {
            }
        });

        Schema::table('hrms_employee_house_requisitions', function (Blueprint $table): void {
            $table->index(['employeeId', 'typeOfAccommodation'], 'hrms_house_req_emp_type_idx');
        });
    }
};
