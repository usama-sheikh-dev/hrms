<?php

declare(strict_types=1);

/**
 * Collapse hrms_offices to exactly 3 type rows (Head / Regional / Sub).
 * Remap centreId on posts & postings to those type IDs; store locations on
 * hrms_posts via orgHeadId / orgRegionalOfficeId / orgSubOfficeId.
 *
 * Does not rewrite employee / wing / designation organogram placement FKs.
 */

use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        $this->addPostOrgColumns();
        $typeIds = $this->ensureThreeTypeOffices();
        $this->backfillPostsFromLegacyOffices($typeIds);
        $this->remapPostingCentreIds($typeIds);
        $this->collapseOfficesToThreeTypes($typeIds);
        $this->dropCatalogOnlyColumns();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_offices', 'parentId')) {
                $table->unsignedBigInteger('parentId')->nullable()->after('id');
            }
            if (! Schema::hasColumn('hrms_offices', 'tierLevel')) {
                $table->string('tierLevel', 32)->nullable();
            }
            if (! Schema::hasColumn('hrms_offices', 'tierId')) {
                $table->unsignedBigInteger('tierId')->nullable();
            }
        });

        if (Schema::hasTable('hrms_posts')) {
            Schema::table('hrms_posts', function (Blueprint $table): void {
                foreach (['orgHeadId', 'orgRegionalOfficeId', 'orgSubOfficeId'] as $column) {
                    if (Schema::hasColumn('hrms_posts', $column)) {
                        try {
                            $table->dropConstrainedForeignId($column);
                        } catch (\Throwable) {
                            $table->dropColumn($column);
                        }
                    }
                }
            });
        }
    }

    private function addPostOrgColumns(): void
    {
        if (! Schema::hasTable('hrms_posts')) {
            return;
        }

        Schema::table('hrms_posts', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_posts', 'orgHeadId')) {
                $table->foreignId('orgHeadId')
                    ->nullable()
                    ->after('centreId')
                    ->constrained('hrms_org_heads')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_posts', 'orgRegionalOfficeId')) {
                $table->foreignId('orgRegionalOfficeId')
                    ->nullable()
                    ->after('orgHeadId')
                    ->constrained('hrms_org_regional_offices')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_posts', 'orgSubOfficeId')) {
                $table->foreignId('orgSubOfficeId')
                    ->nullable()
                    ->after('orgRegionalOfficeId')
                    ->constrained('hrms_org_sub_offices')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }

    /**
     * @return array{head_office: int, regional_office: int, sub_office: int}
     */
    private function ensureThreeTypeOffices(): array
    {
        $now = now();
        $defs = [
            HrmsOfficeScope::HEAD_OFFICE => [
                'code' => 'HEAD_OFFICE',
                'name' => 'Head Office',
                'sortOrder' => 1,
            ],
            HrmsOfficeScope::REGIONAL_OFFICE => [
                'code' => 'REGIONAL_OFFICE',
                'name' => 'Regional Office',
                'sortOrder' => 2,
            ],
            HrmsOfficeScope::SUB_OFFICE => [
                'code' => 'SUB_OFFICE',
                'name' => 'Sub Office',
                'sortOrder' => 3,
            ],
        ];

        $ids = [];

        foreach ($defs as $type => $def) {
            $existingId = DB::table('hrms_offices')->where('code', $def['code'])->value('id');

            $payload = [
                'name' => $def['name'],
                'type' => $type,
                'isActive' => 1,
                'updatedAt' => $now,
            ];
            if (Schema::hasColumn('hrms_offices', 'status')) {
                $payload['status'] = 'active';
            }
            if (Schema::hasColumn('hrms_offices', 'sortOrder')) {
                $payload['sortOrder'] = $def['sortOrder'];
            }
            if (Schema::hasColumn('hrms_offices', 'isFixed')) {
                $payload['isFixed'] = 1;
            }
            if (Schema::hasColumn('hrms_offices', 'parentId')) {
                $payload['parentId'] = null;
            }
            if (Schema::hasColumn('hrms_offices', 'tierLevel')) {
                $payload['tierLevel'] = null;
            }
            if (Schema::hasColumn('hrms_offices', 'tierId')) {
                $payload['tierId'] = null;
            }
            if (Schema::hasColumn('hrms_offices', 'externalId')) {
                $payload['externalId'] = $def['code'];
            }

            if ($existingId) {
                DB::table('hrms_offices')->where('id', $existingId)->update($payload);
                $ids[$type] = (int) $existingId;

                continue;
            }

            $ids[$type] = (int) DB::table('hrms_offices')->insertGetId([
                'code' => $def['code'],
                'provinceId' => null,
                'createdAt' => $now,
                ...$payload,
            ]);
        }

        return $ids;
    }

    /**
     * @param  array{head_office: int, regional_office: int, sub_office: int}  $typeIds
     */
    private function backfillPostsFromLegacyOffices(array $typeIds): void
    {
        if (! Schema::hasTable('hrms_posts') || ! Schema::hasColumn('hrms_posts', 'centreId')) {
            return;
        }

        $defaultHeadId = DB::table('hrms_org_heads')->orderBy('id')->value('id');
        $legacyOffices = DB::table('hrms_offices')
            ->whereNotIn('code', ['HEAD_OFFICE', 'REGIONAL_OFFICE', 'SUB_OFFICE'])
            ->get()
            ->keyBy('id');

        $posts = DB::table('hrms_posts')->whereNotNull('centreId')->orderBy('id')->get();

        foreach ($posts as $post) {
            $legacy = $legacyOffices->get($post->centreId);
            if (! $legacy) {
                // Already pointing at a type row, or unknown — leave org FKs alone.
                continue;
            }

            $orgHeadId = null;
            $orgRoId = null;
            $orgSoId = null;
            $typeKey = HrmsOfficeScope::HEAD_OFFICE;

            $tierLevel = (string) ($legacy->tierLevel ?? '');
            $tierId = $legacy->tierId !== null ? (int) $legacy->tierId : null;
            $legacyType = (string) ($legacy->type ?? '');

            if ($tierLevel === HrmsOrganogram::LEVEL_HEAD && $tierId) {
                $orgHeadId = $tierId;
                $typeKey = HrmsOfficeScope::HEAD_OFFICE;
            } elseif ($tierLevel === HrmsOrganogram::LEVEL_REGIONAL_OFFICE && $tierId) {
                $orgRoId = $tierId;
                $orgHeadId = DB::table('hrms_org_regional_offices')->where('id', $tierId)->value('headId');
                $typeKey = HrmsOfficeScope::REGIONAL_OFFICE;
            } elseif ($tierLevel === HrmsOrganogram::LEVEL_SUB_OFFICE && $tierId) {
                $orgSoId = $tierId;
                $so = DB::table('hrms_org_sub_offices')->where('id', $tierId)->first();
                $orgRoId = $so->regionalOfficeId ?? null;
                if ($orgRoId) {
                    $orgHeadId = DB::table('hrms_org_regional_offices')->where('id', $orgRoId)->value('headId');
                }
                $typeKey = HrmsOfficeScope::SUB_OFFICE;
            } else {
                // Fallback from normalized type / code without tier link.
                if ($legacyType === HrmsOfficeScope::SUB_OFFICE || str_starts_with(strtoupper((string) $legacy->code), 'SO')) {
                    $typeKey = HrmsOfficeScope::SUB_OFFICE;
                } elseif ($legacyType === HrmsOfficeScope::REGIONAL_OFFICE || str_starts_with(strtoupper((string) $legacy->code), 'RO')) {
                    $typeKey = HrmsOfficeScope::REGIONAL_OFFICE;
                } else {
                    $typeKey = HrmsOfficeScope::HEAD_OFFICE;
                    $orgHeadId = $defaultHeadId ? (int) $defaultHeadId : null;
                }
            }

            if ($typeKey === HrmsOfficeScope::HEAD_OFFICE && ! $orgHeadId && $defaultHeadId) {
                $orgHeadId = (int) $defaultHeadId;
            }

            DB::table('hrms_posts')->where('id', $post->id)->update([
                'centreId' => $typeIds[$typeKey],
                'orgHeadId' => $orgHeadId ? (int) $orgHeadId : null,
                'orgRegionalOfficeId' => $orgRoId ? (int) $orgRoId : null,
                'orgSubOfficeId' => $orgSoId ? (int) $orgSoId : null,
                'updatedAt' => now(),
            ]);
        }
    }

    /**
     * @param  array{head_office: int, regional_office: int, sub_office: int}  $typeIds
     */
    private function remapPostingCentreIds(array $typeIds): void
    {
        if (! Schema::hasTable('hrms_employee_postings') || ! Schema::hasColumn('hrms_employee_postings', 'centreId')) {
            return;
        }

        $legacyOffices = DB::table('hrms_offices')
            ->whereNotIn('code', ['HEAD_OFFICE', 'REGIONAL_OFFICE', 'SUB_OFFICE'])
            ->get()
            ->keyBy('id');

        $postings = DB::table('hrms_employee_postings')->whereNotNull('centreId')->orderBy('id')->get();

        foreach ($postings as $posting) {
            $legacy = $legacyOffices->get($posting->centreId);
            if (! $legacy) {
                continue;
            }

            $tierLevel = (string) ($legacy->tierLevel ?? '');
            $legacyType = (string) ($legacy->type ?? '');
            $typeKey = match (true) {
                $tierLevel === HrmsOrganogram::LEVEL_SUB_OFFICE || $legacyType === HrmsOfficeScope::SUB_OFFICE
                    => HrmsOfficeScope::SUB_OFFICE,
                $tierLevel === HrmsOrganogram::LEVEL_REGIONAL_OFFICE || $legacyType === HrmsOfficeScope::REGIONAL_OFFICE
                    => HrmsOfficeScope::REGIONAL_OFFICE,
                default => HrmsOfficeScope::HEAD_OFFICE,
            };

            // Prefer existing org FKs on the posting when present.
            if (! empty($posting->orgSubOfficeId)) {
                $typeKey = HrmsOfficeScope::SUB_OFFICE;
            } elseif (! empty($posting->orgRegionalOfficeId)) {
                $typeKey = HrmsOfficeScope::REGIONAL_OFFICE;
            } elseif (! empty($posting->orgHeadId)) {
                $typeKey = HrmsOfficeScope::HEAD_OFFICE;
            }

            DB::table('hrms_employee_postings')->where('id', $posting->id)->update([
                'centreId' => $typeIds[$typeKey],
                'updatedAt' => now(),
            ]);
        }
    }

    /**
     * @param  array{head_office: int, regional_office: int, sub_office: int}  $typeIds
     */
    private function collapseOfficesToThreeTypes(array $typeIds): void
    {
        $keepIds = array_values($typeIds);

        // Drop centreId FKs so we can delete legacy office rows.
        $this->dropCentreForeignKeys();

        // Null any stray centreIds that still point outside the 3 types.
        if (Schema::hasTable('hrms_posts')) {
            DB::table('hrms_posts')
                ->whereNotNull('centreId')
                ->whereNotIn('centreId', $keepIds)
                ->update(['centreId' => null, 'updatedAt' => now()]);
        }
        if (Schema::hasTable('hrms_employee_postings')) {
            DB::table('hrms_employee_postings')
                ->whereNotNull('centreId')
                ->whereNotIn('centreId', $keepIds)
                ->update(['centreId' => null, 'updatedAt' => now()]);
        }

        DB::table('hrms_offices')->whereNotIn('id', $keepIds)->delete();

        // Ensure type/code/name are canonical on the 3 rows.
        $now = now();
        DB::table('hrms_offices')->where('id', $typeIds[HrmsOfficeScope::HEAD_OFFICE])->update([
            'code' => 'HEAD_OFFICE',
            'name' => 'Head Office',
            'type' => HrmsOfficeScope::HEAD_OFFICE,
            'isActive' => 1,
            'status' => 'active',
            'isFixed' => 1,
            'sortOrder' => 1,
            'parentId' => null,
            'tierLevel' => null,
            'tierId' => null,
            'updatedAt' => $now,
        ]);
        DB::table('hrms_offices')->where('id', $typeIds[HrmsOfficeScope::REGIONAL_OFFICE])->update([
            'code' => 'REGIONAL_OFFICE',
            'name' => 'Regional Office',
            'type' => HrmsOfficeScope::REGIONAL_OFFICE,
            'isActive' => 1,
            'status' => 'active',
            'isFixed' => 1,
            'sortOrder' => 2,
            'parentId' => null,
            'tierLevel' => null,
            'tierId' => null,
            'updatedAt' => $now,
        ]);
        DB::table('hrms_offices')->where('id', $typeIds[HrmsOfficeScope::SUB_OFFICE])->update([
            'code' => 'SUB_OFFICE',
            'name' => 'Sub Office',
            'type' => HrmsOfficeScope::SUB_OFFICE,
            'isActive' => 1,
            'status' => 'active',
            'isFixed' => 1,
            'sortOrder' => 3,
            'parentId' => null,
            'tierLevel' => null,
            'tierId' => null,
            'updatedAt' => $now,
        ]);

        $this->recreateCentreForeignKeys();
    }

    private function dropCatalogOnlyColumns(): void
    {
        // Drop unique index on (tierLevel, tierId) if present.
        $indexExists = collect(DB::select('SHOW INDEX FROM hrms_offices WHERE Key_name = ?', ['hrms_offices_tier_unique']))
            ->isNotEmpty();
        if ($indexExists) {
            Schema::table('hrms_offices', function (Blueprint $table): void {
                $table->dropUnique('hrms_offices_tier_unique');
            });
        }

        // Drop parentId FK if present.
        try {
            Schema::table('hrms_offices', function (Blueprint $table): void {
                $table->dropForeign(['parentId']);
            });
        } catch (\Throwable) {
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            foreach (['parentId', 'tierLevel', 'tierId'] as $col) {
                if (Schema::hasColumn('hrms_offices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function dropCentreForeignKeys(): void
    {
        foreach (['hrms_posts', 'hrms_employee_postings'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'centreId')) {
                continue;
            }

            $fks = DB::select(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = 'centreId'
                   AND REFERENCED_TABLE_NAME = 'hrms_offices'",
                [$tableName]
            );

            foreach ($fks as $fk) {
                $name = $fk->CONSTRAINT_NAME;
                DB::statement("ALTER TABLE `{$tableName}` DROP FOREIGN KEY `{$name}`");
            }
        }
    }

    private function recreateCentreForeignKeys(): void
    {
        foreach (['hrms_posts', 'hrms_employee_postings'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'centreId')) {
                continue;
            }

            $exists = collect(DB::select(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = 'centreId'
                   AND REFERENCED_TABLE_NAME = 'hrms_offices'",
                [$tableName]
            ))->isNotEmpty();

            if ($exists) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('centreId')
                    ->references('id')
                    ->on('hrms_offices')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }
    }
};
