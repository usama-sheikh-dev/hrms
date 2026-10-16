<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'quotaId',
        'governmentServiceEntryDate',
        'dateOfRetirement',
        'previousDepartmentName',
        'previousDesignationWithBps',
        'initialDeputationPeriodYears',
        'deputationCompletionDate',
        'firstTimePostingInNavttc',
        'deputationTermNumber',
        'deputationFileNo',
        'projectId',
        'contractScheme',
        'duration',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $this->dropForeignKeysFor(['quotaId', 'projectId']);

        $columns = array_values(array_filter(
            self::COLUMNS,
            static fn (string $column): bool => Schema::hasColumn('hrms_employees', $column),
        ));

        if ($columns !== []) {
            Schema::table('hrms_employees', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employees', 'quotaId')) {
                $table->unsignedBigInteger('quotaId')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'governmentServiceEntryDate')) {
                $table->date('governmentServiceEntryDate')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'dateOfRetirement')) {
                $table->date('dateOfRetirement')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'previousDepartmentName')) {
                $table->string('previousDepartmentName', 255)->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'previousDesignationWithBps')) {
                $table->string('previousDesignationWithBps', 255)->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'initialDeputationPeriodYears')) {
                $table->unsignedInteger('initialDeputationPeriodYears')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationCompletionDate')) {
                $table->date('deputationCompletionDate')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'firstTimePostingInNavttc')) {
                $table->string('firstTimePostingInNavttc', 10)->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationTermNumber')) {
                $table->string('deputationTermNumber', 20)->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationFileNo')) {
                $table->string('deputationFileNo', 100)->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'projectId')) {
                $table->unsignedBigInteger('projectId')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'contractScheme')) {
                $table->string('contractScheme', 50)->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'duration')) {
                $table->string('duration', 255)->nullable();
            }
        });
    }

    /** @param list<string> $columns */
    private function dropForeignKeysFor(array $columns): void
    {
        if (! method_exists(Schema::getFacadeRoot(), 'getForeignKeys')) {
            return;
        }

        foreach (Schema::getForeignKeys('hrms_employees') as $foreign) {
            $foreignColumns = $foreign['columns'] ?? [];
            if (array_intersect($columns, $foreignColumns) === []) {
                continue;
            }

            Schema::table('hrms_employees', function (Blueprint $table) use ($foreign): void {
                $table->dropForeign($foreign['name']);
            });
        }
    }
};
