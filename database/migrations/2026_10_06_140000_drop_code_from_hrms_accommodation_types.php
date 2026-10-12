<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Accommodation types no longer use a display code; house requisitions store the type id.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_accommodation_types')) {
            return;
        }

        $this->remapHouseRequisitionValuesToIds();

        $this->dropIndexIfExists('hrms_accommodation_types', 'hrms_accommodation_types_code_unique', unique: true);

        if (Schema::hasColumn('hrms_accommodation_types', 'code')) {
            Schema::table('hrms_accommodation_types', function (Blueprint $table): void {
                $table->dropColumn('code');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_accommodation_types')) {
            return;
        }

        if (! Schema::hasColumn('hrms_accommodation_types', 'code')) {
            Schema::table('hrms_accommodation_types', function (Blueprint $table): void {
                $table->string('code', 50)->nullable()->after('id');
            });
        }

        if (Schema::hasColumn('hrms_accommodation_types', 'code') && ! $this->indexExists('hrms_accommodation_types', 'hrms_accommodation_types_code_unique')) {
            Schema::table('hrms_accommodation_types', function (Blueprint $table): void {
                $table->unique('code', 'hrms_accommodation_types_code_unique');
            });
        }
    }

    private function remapHouseRequisitionValuesToIds(): void
    {
        if (! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employee_house_requisitions', 'typeOfAccommodation')) {
            return;
        }

        if (! Schema::hasColumn('hrms_accommodation_types', 'code')) {
            return;
        }

        $types = DB::table('hrms_accommodation_types')->select(['id', 'code', 'name'])->get();

        foreach ($types as $type) {
            $codes = array_values(array_filter([
                (string) $type->code,
                match (strtolower((string) $type->code)) {
                    'acc-0001' => 'government_owned',
                    'acc-0002' => 'hired',
                    default => null,
                },
                match (true) {
                    str_contains(strtolower((string) $type->name), 'govt')
                        || str_contains(strtolower((string) $type->name), 'government') => 'government_owned',
                    str_contains(strtolower((string) $type->name), 'hir') => 'hired',
                    default => null,
                },
            ]));

            if ($codes === []) {
                continue;
            }

            DB::table('hrms_employee_house_requisitions')
                ->whereIn('typeOfAccommodation', $codes)
                ->update(['typeOfAccommodation' => (string) $type->id]);
        }
    }

    private function dropIndexIfExists(string $table, string $indexName, bool $unique): void
    {
        if (! $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName, $unique): void {
            if ($unique) {
                $blueprint->dropUnique($indexName);
            } else {
                $blueprint->dropIndex($indexName);
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return collect(DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = ?', [$indexName]))
            ->isNotEmpty();
    }
};
