<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keep only UI-backed disciplinary fields:
 * Type of Penalty (severity), Penalty (actionType), Date of Penalty (actionDate),
 * Authority, Remarks — plus employeeId and timestamps.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const DROP_COLUMNS = [
        'incidentDate',
        'orderReference',
        'description',
        'status',
        'documentPath',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            return;
        }

        $toDrop = array_values(array_filter(
            self::DROP_COLUMNS,
            fn (string $column): bool => Schema::hasColumn('hrms_employee_disciplinary_actions', $column),
        ));

        if ($toDrop === []) {
            return;
        }

        Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table) use ($toDrop): void {
            $table->dropColumn($toDrop);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            return;
        }

        Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'incidentDate')) {
                $table->date('incidentDate')->nullable()->after('actionType');
            }
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'orderReference')) {
                $table->string('orderReference', 150)->nullable()->after('actionDate');
            }
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'description')) {
                $table->text('description')->nullable()->after('severity');
            }
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'status')) {
                $table->string('status', 50)->default('active')->after('description');
            }
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'documentPath')) {
                $table->string('documentPath', 500)->nullable()->after('remarks');
            }
        });
    }
};
