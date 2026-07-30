<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employees', 'initialContractPeriodMonths')) {
                $table->unsignedSmallInteger('initialContractPeriodMonths')->nullable()->after('deputationExpiryDate');
            }
            if (! Schema::hasColumn('hrms_employees', 'contractInitialExpiryDate')) {
                $table->date('contractInitialExpiryDate')->nullable()->after('initialContractPeriodMonths');
            }
            if (! Schema::hasColumn('hrms_employees', 'contractExtensionMonths')) {
                $table->unsignedSmallInteger('contractExtensionMonths')->nullable()->after('contractInitialExpiryDate');
            }
            if (! Schema::hasColumn('hrms_employees', 'contractExtendedFrom')) {
                $table->date('contractExtendedFrom')->nullable()->after('contractExtensionMonths');
            }
            if (! Schema::hasColumn('hrms_employees', 'contractExpiryDate')) {
                $table->date('contractExpiryDate')->nullable()->after('contractExtendedFrom');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) {
            $drop = array_values(array_filter([
                Schema::hasColumn('hrms_employees', 'initialContractPeriodMonths') ? 'initialContractPeriodMonths' : null,
                Schema::hasColumn('hrms_employees', 'contractInitialExpiryDate') ? 'contractInitialExpiryDate' : null,
                Schema::hasColumn('hrms_employees', 'contractExtensionMonths') ? 'contractExtensionMonths' : null,
                Schema::hasColumn('hrms_employees', 'contractExtendedFrom') ? 'contractExtendedFrom' : null,
                Schema::hasColumn('hrms_employees', 'contractExpiryDate') ? 'contractExpiryDate' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
