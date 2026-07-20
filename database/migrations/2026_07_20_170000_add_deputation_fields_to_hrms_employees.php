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
            if (! Schema::hasColumn('hrms_employees', 'initialDeputationPeriodYears')) {
                $table->unsignedTinyInteger('initialDeputationPeriodYears')->nullable()->after('previousDesignationWithBps');
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationCompletionDate')) {
                $table->date('deputationCompletionDate')->nullable()->after('initialDeputationPeriodYears');
            }
            if (! Schema::hasColumn('hrms_employees', 'firstTimePostingInNavttc')) {
                $table->string('firstTimePostingInNavttc', 10)->nullable()->after('deputationCompletionDate');
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationTermNumber')) {
                $table->string('deputationTermNumber', 20)->nullable()->after('firstTimePostingInNavttc');
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationFileNo')) {
                $table->string('deputationFileNo', 100)->nullable()->after('deputationTermNumber');
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationExtensionYears')) {
                $table->unsignedTinyInteger('deputationExtensionYears')->nullable()->after('deputationFileNo');
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationExtendedFrom')) {
                $table->date('deputationExtendedFrom')->nullable()->after('deputationExtensionYears');
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationExpiryDate')) {
                $table->date('deputationExpiryDate')->nullable()->after('deputationExtendedFrom');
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
                Schema::hasColumn('hrms_employees', 'initialDeputationPeriodYears') ? 'initialDeputationPeriodYears' : null,
                Schema::hasColumn('hrms_employees', 'deputationCompletionDate') ? 'deputationCompletionDate' : null,
                Schema::hasColumn('hrms_employees', 'firstTimePostingInNavttc') ? 'firstTimePostingInNavttc' : null,
                Schema::hasColumn('hrms_employees', 'deputationTermNumber') ? 'deputationTermNumber' : null,
                Schema::hasColumn('hrms_employees', 'deputationFileNo') ? 'deputationFileNo' : null,
                Schema::hasColumn('hrms_employees', 'deputationExtensionYears') ? 'deputationExtensionYears' : null,
                Schema::hasColumn('hrms_employees', 'deputationExtendedFrom') ? 'deputationExtendedFrom' : null,
                Schema::hasColumn('hrms_employees', 'deputationExpiryDate') ? 'deputationExpiryDate' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
