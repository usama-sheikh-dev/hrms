<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DD/AD tiers: drop externalId sync keys; relations already use tier ids
 * (orgSubSection1Id / orgSubSection2Id, section1Id, from/toOrgSubSection*).
 * Org-unit mirrors keep their own externalId (legacy seed keys or synthetic org-dd-/org-ad-{id}).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->dropExternalIdFrom(
            'hrms_org_deputy_directors',
            [
                'hrms_org_section_1_externalid_unique',
                'hrms_org_deputy_directors_externalid_unique',
            ],
        );

        $this->dropExternalIdFrom(
            'hrms_org_assistant_directors',
            [
                'hrms_org_section_2_externalid_unique',
                'hrms_org_assistant_directors_externalid_unique',
            ],
        );
    }

    public function down(): void
    {
        $this->restoreExternalId(
            'hrms_org_deputy_directors',
            'hrms_org_section_1_externalid_unique',
        );

        $this->restoreExternalId(
            'hrms_org_assistant_directors',
            'hrms_org_section_2_externalid_unique',
        );
    }

    /**
     * @param  list<string>  $indexNames
     */
    private function dropExternalIdFrom(string $table, array $indexNames): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($indexNames as $indexName) {
            $this->dropIndexIfExists($table, $indexName);
        }

        if (Schema::hasColumn($table, 'externalId')) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('externalId');
            });
        }
    }

    private function restoreExternalId(string $table, string $uniqueIndex): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        if (! Schema::hasColumn($table, 'externalId')) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->string('externalId', 64)->nullable()->after('id');
            });
        }

        if (! $this->indexExists($table, $uniqueIndex)) {
            Schema::table($table, function (Blueprint $blueprint) use ($uniqueIndex): void {
                $blueprint->unique('externalId', $uniqueIndex);
            });
        }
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
