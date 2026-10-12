<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replace legacy deputation columns with the simplified action-form shape.
 * Keeps: employeeId, borrowingDepartment, status, createdAt, updatedAt.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_deputations')) {
            return;
        }

        Schema::table('hrms_deputations', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_deputations', 'deputationAgainstDesignationId')) {
                $table->dropConstrainedForeignId('deputationAgainstDesignationId');
            }
        });

        $legacyColumns = [
            'parentOffice',
            'parentOfficeDesignation',
            'parentOfficePayScale',
            'occupationalGroupCtp',
            'dateOfEntryIntoGovtService',
            'dateOfSuperannuation',
            'initialDeputationPeriodYears',
            'dateOfJoiningInNavttc',
            'dateOfCompletionOfDeputation',
            'payScaleInNavttc',
            'firstTimePostingInNavttc',
            'deputationTermNumber',
            'deputationFileNo',
            'extensionFurtherPeriodYears',
            'extendedWithEffectFrom',
            'dateOfExpiryOfDeputation',
        ];

        $toDrop = array_values(array_filter(
            $legacyColumns,
            static fn (string $column): bool => Schema::hasColumn('hrms_deputations', $column),
        ));

        if ($toDrop !== []) {
            Schema::table('hrms_deputations', function (Blueprint $table) use ($toDrop): void {
                $table->dropColumn($toDrop);
            });
        }

        Schema::table('hrms_deputations', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_deputations', 'borrowingDepartment')) {
                $table->string('borrowingDepartment', 255)->nullable()->after('employeeId');
            }
            if (! Schema::hasColumn('hrms_deputations', 'payScale')) {
                $table->string('payScale', 100)->nullable()->after('borrowingDepartment');
            }
            if (! Schema::hasColumn('hrms_deputations', 'designation')) {
                $table->string('designation', 255)->nullable()->after('payScale');
            }
            if (! Schema::hasColumn('hrms_deputations', 'deputationPeriodYears')) {
                $table->unsignedTinyInteger('deputationPeriodYears')->nullable()->after('designation');
            }
            if (! Schema::hasColumn('hrms_deputations', 'startDate')) {
                $table->date('startDate')->nullable()->after('deputationPeriodYears');
            }
            if (! Schema::hasColumn('hrms_deputations', 'endDate')) {
                $table->date('endDate')->nullable()->after('startDate');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_deputations')) {
            return;
        }

        $newColumns = [
            'payScale',
            'designation',
            'deputationPeriodYears',
            'startDate',
            'endDate',
        ];

        $toDrop = array_values(array_filter(
            $newColumns,
            static fn (string $column): bool => Schema::hasColumn('hrms_deputations', $column),
        ));

        if ($toDrop !== []) {
            Schema::table('hrms_deputations', function (Blueprint $table) use ($toDrop): void {
                $table->dropColumn($toDrop);
            });
        }

        Schema::table('hrms_deputations', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_deputations', 'parentOffice')) {
                $table->string('parentOffice', 255)->nullable()->after('employeeId');
            }
            if (! Schema::hasColumn('hrms_deputations', 'parentOfficeDesignation')) {
                $table->string('parentOfficeDesignation', 255)->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'parentOfficePayScale')) {
                $table->string('parentOfficePayScale', 100)->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'occupationalGroupCtp')) {
                $table->string('occupationalGroupCtp', 255)->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'dateOfEntryIntoGovtService')) {
                $table->date('dateOfEntryIntoGovtService')->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'dateOfSuperannuation')) {
                $table->date('dateOfSuperannuation')->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'initialDeputationPeriodYears')) {
                $table->unsignedTinyInteger('initialDeputationPeriodYears')->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'dateOfJoiningInNavttc')) {
                $table->date('dateOfJoiningInNavttc')->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'dateOfCompletionOfDeputation')) {
                $table->date('dateOfCompletionOfDeputation')->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'deputationAgainstDesignationId')) {
                $table->foreignId('deputationAgainstDesignationId')
                    ->nullable()
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('hrms_deputations', 'payScaleInNavttc')) {
                $table->string('payScaleInNavttc', 100)->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'firstTimePostingInNavttc')) {
                $table->string('firstTimePostingInNavttc', 10)->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'deputationTermNumber')) {
                $table->string('deputationTermNumber', 20)->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'deputationFileNo')) {
                $table->string('deputationFileNo', 100)->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'extensionFurtherPeriodYears')) {
                $table->unsignedTinyInteger('extensionFurtherPeriodYears')->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'extendedWithEffectFrom')) {
                $table->date('extendedWithEffectFrom')->nullable();
            }
            if (! Schema::hasColumn('hrms_deputations', 'dateOfExpiryOfDeputation')) {
                $table->date('dateOfExpiryOfDeputation')->nullable();
            }
        });
    }
};
