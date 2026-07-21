<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employee_postings', 'placeOfPosting')) {
                $table->string('placeOfPosting', 150)->nullable()->after('officeScope');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'sectionName')) {
                $table->string('sectionName', 150)->nullable()->after('orgSectionId');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'chargePositionId')) {
                $table->foreignId('chargePositionId')
                    ->nullable()
                    ->after('chargeType')
                    ->constrained('hrms_positions')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_employee_postings', 'chargePositionId')) {
                $table->dropConstrainedForeignId('chargePositionId');
            }

            $drop = array_values(array_filter([
                Schema::hasColumn('hrms_employee_postings', 'placeOfPosting') ? 'placeOfPosting' : null,
                Schema::hasColumn('hrms_employee_postings', 'sectionName') ? 'sectionName' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
