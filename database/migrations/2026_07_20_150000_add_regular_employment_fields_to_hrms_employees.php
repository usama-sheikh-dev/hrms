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
            if (! Schema::hasColumn('hrms_employees', 'governmentServiceEntryDate')) {
                $table->date('governmentServiceEntryDate')->nullable()->after('joiningDate');
            }

            if (! Schema::hasColumn('hrms_employees', 'payScaleId')) {
                $table->foreignId('payScaleId')
                    ->nullable()
                    ->after('positionId')
                    ->constrained('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employees', 'quotaId')) {
                $table->foreignId('quotaId')
                    ->nullable()
                    ->after('payScaleId')
                    ->constrained('hrms_quotas')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employees', 'previousDepartmentName')) {
                $table->string('previousDepartmentName', 255)->nullable()->after('quotaId');
            }

            if (! Schema::hasColumn('hrms_employees', 'previousDesignationWithBps')) {
                $table->string('previousDesignationWithBps', 255)->nullable()->after('previousDepartmentName');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_employees', 'quotaId')) {
                $table->dropConstrainedForeignId('quotaId');
            }
            if (Schema::hasColumn('hrms_employees', 'payScaleId')) {
                $table->dropConstrainedForeignId('payScaleId');
            }

            $drop = array_values(array_filter([
                Schema::hasColumn('hrms_employees', 'governmentServiceEntryDate') ? 'governmentServiceEntryDate' : null,
                Schema::hasColumn('hrms_employees', 'previousDepartmentName') ? 'previousDepartmentName' : null,
                Schema::hasColumn('hrms_employees', 'previousDesignationWithBps') ? 'previousDesignationWithBps' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
