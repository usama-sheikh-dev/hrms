<?php

declare(strict_types=1);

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

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_postings', 'opsEnabled')) {
                $table->boolean('opsEnabled')->default(false)->after('duration');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'opsDesignationId')) {
                $table->foreignId('opsDesignationId')
                    ->nullable()
                    ->after('opsEnabled')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });

        $toDrop = array_values(array_filter([
            Schema::hasColumn('hrms_employee_postings', 'timeScaleEnabled') ? 'timeScaleEnabled' : null,
            Schema::hasColumn('hrms_employee_postings', 'timeScaleBps') ? 'timeScaleBps' : null,
            Schema::hasColumn('hrms_employee_postings', 'timeScaleDate') ? 'timeScaleDate' : null,
            Schema::hasColumn('hrms_employee_postings', 'timeScaleEndDate') ? 'timeScaleEndDate' : null,
        ]));

        if ($toDrop !== []) {
            Schema::table('hrms_employee_postings', function (Blueprint $table) use ($toDrop): void {
                $table->dropColumn($toDrop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_postings', 'opsDesignationId')) {
                $table->dropConstrainedForeignId('opsDesignationId');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'opsEnabled')) {
                $table->dropColumn('opsEnabled');
            }
        });

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleEnabled')) {
                $table->boolean('timeScaleEnabled')->default(false)->after('duration');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleBps')) {
                $table->unsignedSmallInteger('timeScaleBps')->nullable()->after('timeScaleEnabled');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleDate')) {
                $table->date('timeScaleDate')->nullable()->after('timeScaleBps');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleEndDate')) {
                $table->date('timeScaleEndDate')->nullable()->after('timeScaleDate');
            }
        });
    }
};
