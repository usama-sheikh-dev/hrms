<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Charge types: drop semantic code; store autofill period settings; refresh position rules.
 */
return new class extends Migration
{
    /**
     * @var list<array{name: string, code: string, positionRule: string, autoFilledDate: string, days: int, sortOrder: int}>
     */
    private const UPDATES = [
        [
            'name' => 'Additional Charge',
            'code' => 'additional_charge',
            'positionRule' => 'current',
            'autoFilledDate' => 'yes',
            'days' => 89,
            'sortOrder' => 1,
        ],
        [
            'name' => 'Current Charge',
            'code' => 'current_charge',
            'positionRule' => 'one_up',
            'autoFilledDate' => 'yes',
            'days' => 89,
            'sortOrder' => 2,
        ],
        [
            'name' => 'Acting Charge',
            'code' => 'acting_charge',
            'positionRule' => 'current_and_one_up',
            'autoFilledDate' => 'no',
            'days' => 0,
            'sortOrder' => 3,
        ],
        [
            'name' => 'Look After Charge',
            'code' => 'look_after_charge',
            'positionRule' => 'current_and_one_up',
            'autoFilledDate' => 'no',
            'days' => 0,
            'sortOrder' => 4,
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_charge_types')) {
            return;
        }

        Schema::table('hrms_charge_types', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_charge_types', 'autoFilledDate')) {
                $table->enum('autoFilledDate', ['yes', 'no'])->default('no')->after('positionRule');
            }
            if (! Schema::hasColumn('hrms_charge_types', 'days')) {
                $table->unsignedInteger('days')->default(0)->after('autoFilledDate');
            }
        });

        $hasCode = Schema::hasColumn('hrms_charge_types', 'code');

        foreach (self::UPDATES as $row) {
            $query = DB::table('hrms_charge_types');

            if ($hasCode) {
                $query->where(function ($q) use ($row): void {
                    $q->where('code', $row['code'])
                        ->orWhere('name', $row['name']);
                });
            } else {
                $query->where('name', $row['name']);
            }

            $query->update([
                'name' => $row['name'],
                'positionRule' => $row['positionRule'],
                'autoFilledDate' => $row['autoFilledDate'],
                'days' => $row['days'],
                'sortOrder' => $row['sortOrder'],
                'status' => 'active',
            ]);
        }

        if ($hasCode) {
            $this->dropIndexIfExists('hrms_charge_types', 'hrms_charge_types_code_unique');

            Schema::table('hrms_charge_types', function (Blueprint $table): void {
                $table->dropColumn('code');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_charge_types')) {
            return;
        }

        if (! Schema::hasColumn('hrms_charge_types', 'code')) {
            Schema::table('hrms_charge_types', function (Blueprint $table): void {
                $table->string('code', 50)->nullable()->after('id');
            });
        }

        foreach (self::UPDATES as $row) {
            DB::table('hrms_charge_types')
                ->where('name', $row['name'])
                ->update([
                    'code' => $row['code'],
                    // Previous catalog rules before this migration.
                    'positionRule' => match ($row['code']) {
                        'additional_charge' => 'current_and_one_up',
                        default => 'current',
                    },
                ]);
        }

        if (Schema::hasColumn('hrms_charge_types', 'code')
            && ! $this->indexExists('hrms_charge_types', 'hrms_charge_types_code_unique')
        ) {
            Schema::table('hrms_charge_types', function (Blueprint $table): void {
                $table->unique('code', 'hrms_charge_types_code_unique');
            });
        }

        Schema::table('hrms_charge_types', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_charge_types', 'days')) {
                $table->dropColumn('days');
            }
            if (Schema::hasColumn('hrms_charge_types', 'autoFilledDate')) {
                $table->dropColumn('autoFilledDate');
            }
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropUnique($indexName);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return collect(DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = ?', [$indexName]))
            ->isNotEmpty();
    }
};
