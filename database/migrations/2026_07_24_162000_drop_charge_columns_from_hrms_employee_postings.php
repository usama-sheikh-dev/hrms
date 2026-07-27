<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Charge fields belong on extension (appointment period context), not posting.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const COLUMNS = [
        'chargeType',
        'chargeDesignationId',
        'chargePeriod',
        'chargePeriodFrom',
        'chargePeriodTo',
        'chargeDuration',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        if (Schema::hasColumn('hrms_employee_postings', 'chargeDesignationId')) {
            Schema::table('hrms_employee_postings', function (Blueprint $table): void {
                try {
                    $table->dropForeign(['chargeDesignationId']);
                } catch (\Throwable) {
                    // FK name may differ or already dropped.
                }
            });
        }

        $toDrop = array_values(array_filter(
            self::COLUMNS,
            fn (string $column): bool => Schema::hasColumn('hrms_employee_postings', $column),
        ));

        if ($toDrop === []) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) use ($toDrop): void {
            $table->dropColumn($toDrop);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_postings', 'chargeType')) {
                $table->string('chargeType', 50)->nullable()->after('timeScaleDate');
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'chargeDesignationId')) {
                $table->foreignId('chargeDesignationId')
                    ->nullable()
                    ->after('chargeType')
                    ->constrained('hrms_designations')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'chargePeriod')) {
                $table->string('chargePeriod', 50)->nullable()->after('chargeDesignationId');
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'chargePeriodFrom')) {
                $table->date('chargePeriodFrom')->nullable()->after('chargePeriod');
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'chargePeriodTo')) {
                $table->date('chargePeriodTo')->nullable()->after('chargePeriodFrom');
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'chargeDuration')) {
                $table->string('chargeDuration', 100)->nullable()->after('chargePeriodTo');
            }
        });
    }
};
