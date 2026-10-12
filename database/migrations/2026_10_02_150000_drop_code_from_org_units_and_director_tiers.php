<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drop display `code` from unified org units and Director / DD / AD tier tables.
 * Head / Wing / RO / SO tiers already dropped code earlier.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->dropCodeFromTable('hrms_org_directors', [
            'hrms_org_sections_wingid_code_unique',
            'hrms_org_directors_wingid_code_unique',
        ]);

        $this->dropCodeFromTable('hrms_org_deputy_directors', [
            'hrms_org_section_1_sectionid_code_unique',
            'hrms_org_deputy_directors_sectionid_code_unique',
        ]);

        $this->dropCodeFromTable('hrms_org_assistant_directors', [
            'hrms_org_section_2_section1id_code_unique',
            'hrms_org_assistant_directors_section1id_code_unique',
        ]);

        $this->dropCodeFromTable('hrms_org_units', [
            'hrms_org_units_level_code_unique',
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_org_directors') && ! Schema::hasColumn('hrms_org_directors', 'code')) {
            Schema::table('hrms_org_directors', function (Blueprint $table): void {
                $table->string('code', 40)->nullable()->after('wingId');
            });
        }

        if (Schema::hasTable('hrms_org_deputy_directors') && ! Schema::hasColumn('hrms_org_deputy_directors', 'code')) {
            Schema::table('hrms_org_deputy_directors', function (Blueprint $table): void {
                $table->string('code', 40)->nullable()->after('sectionId');
            });
        }

        if (Schema::hasTable('hrms_org_assistant_directors') && ! Schema::hasColumn('hrms_org_assistant_directors', 'code')) {
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->string('code', 40)->nullable()->after('section1Id');
            });
        }

        if (Schema::hasTable('hrms_org_units') && ! Schema::hasColumn('hrms_org_units', 'code')) {
            Schema::table('hrms_org_units', function (Blueprint $table): void {
                $table->string('code', 40)->nullable()->after('name');
            });
        }
    }

    /**
     * @param  list<string>  $indexNames
     */
    private function dropCodeFromTable(string $table, array $indexNames): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'code')) {
            return;
        }

        foreach ($indexNames as $indexName) {
            $this->dropIndexIfExists($table, $indexName);
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            if (Schema::hasColumn($table, 'code')) {
                $blueprint->dropColumn('code');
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
