<?php

declare(strict_types=1);

use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Redesign hrms_offices as the unified office catalog with exactly 3 types
 * (head_office / regional_office / sub_office) + parentId hierarchy.
 *
 * Organogram tier tables (heads / regional_offices / sub_offices) stay intact
 * so existing employee / wing / posting FK mappings are undisturbed.
 * Each office row links back via (tierLevel, tierId).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_offices', 'parentId')) {
                $table->unsignedBigInteger('parentId')->nullable()->after('id');
            }
            if (! Schema::hasColumn('hrms_offices', 'externalId')) {
                $table->string('externalId', 64)->nullable()->after('code');
            }
            if (! Schema::hasColumn('hrms_offices', 'sortOrder')) {
                $table->unsignedSmallInteger('sortOrder')->default(0)->after('provinceId');
            }
            if (! Schema::hasColumn('hrms_offices', 'status')) {
                $table->string('status', 20)->default('active')->after('isActive');
            }
            if (! Schema::hasColumn('hrms_offices', 'isFixed')) {
                $table->boolean('isFixed')->default(false)->after('status');
            }
            if (! Schema::hasColumn('hrms_offices', 'tierLevel')) {
                $table->string('tierLevel', 32)->nullable()->after('isFixed');
            }
            if (! Schema::hasColumn('hrms_offices', 'tierId')) {
                $table->unsignedBigInteger('tierId')->nullable()->after('tierLevel');
            }
        });

        // Normalize legacy free-text types before syncing from organogram.
        DB::table('hrms_offices')->orderBy('id')->each(function ($row): void {
            $type = strtoupper(trim((string) ($row->type ?? '')));
            $code = strtoupper(trim((string) ($row->code ?? '')));
            $name = strtoupper(trim((string) ($row->name ?? '')));

            $canonical = match (true) {
                in_array($type, ['HQ', 'HEAD', 'HEAD_OFFICE', 'HEAD OFFICE'], true)
                    || str_contains($code, 'HQ')
                    || str_contains($name, 'HEAD OFFICE')
                    || str_contains($name, 'NAVTTC HQ') => HrmsOfficeScope::HEAD_OFFICE,
                // Legacy catalog incorrectly labeled several Sub Offices as RO_*.
                in_array($code, ['RO_GB', 'RO_MULTAN', 'RO_LARKANA', 'RO_FATA', 'RO_GWADAR'], true) => HrmsOfficeScope::SUB_OFFICE,
                in_array($type, ['RO', 'REGIONAL', 'REGIONAL_OFFICE', 'REGIONAL OFFICE'], true)
                    || str_starts_with($code, 'RO') => HrmsOfficeScope::REGIONAL_OFFICE,
                in_array($type, ['SO', 'SUB', 'SUB_OFFICE', 'SUB OFFICE'], true)
                    || str_starts_with($code, 'SO') => HrmsOfficeScope::SUB_OFFICE,
                default => HrmsOfficeScope::REGIONAL_OFFICE,
            };

            DB::table('hrms_offices')->where('id', $row->id)->update([
                'type' => $canonical,
                'status' => ((int) ($row->isActive ?? 1) === 1) ? 'active' : 'inactive',
                'updatedAt' => now(),
            ]);
        });

        $this->syncFromOrganogramTiers();

        $indexExists = collect(DB::select('SHOW INDEX FROM hrms_offices WHERE Key_name = ?', ['hrms_offices_tier_unique']))
            ->isNotEmpty();
        if (! $indexExists) {
            Schema::table('hrms_offices', function (Blueprint $table): void {
                $table->unique(['tierLevel', 'tierId'], 'hrms_offices_tier_unique');
            });
        }

        $parentFkExists = collect(DB::select(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'hrms_offices'
               AND COLUMN_NAME = 'parentId'
               AND REFERENCED_TABLE_NAME IS NOT NULL"
        ))->isNotEmpty();

        if (! $parentFkExists && Schema::hasColumn('hrms_offices', 'parentId')) {
            Schema::table('hrms_offices', function (Blueprint $table): void {
                $table->foreign('parentId')
                    ->references('id')
                    ->on('hrms_offices')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            try {
                $table->dropForeign(['parentId']);
            } catch (\Throwable) {
            }
            try {
                $table->dropUnique('hrms_offices_tier_unique');
            } catch (\Throwable) {
            }
        });

        Schema::table('hrms_offices', function (Blueprint $table): void {
            foreach (['parentId', 'externalId', 'sortOrder', 'status', 'isFixed', 'tierLevel', 'tierId'] as $col) {
                if (Schema::hasColumn('hrms_offices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function syncFromOrganogramTiers(): void
    {
        if (! Schema::hasTable('hrms_org_heads')
            || ! Schema::hasTable('hrms_org_regional_offices')
            || ! Schema::hasTable('hrms_org_sub_offices')) {
            return;
        }

        $now = now();
        $headOfficeIdsByTier = [];

        foreach (DB::table('hrms_org_heads')->orderBy('id')->get() as $head) {
            $officeId = $this->upsertOffice([
                'type' => HrmsOfficeScope::HEAD_OFFICE,
                'parentId' => null,
                'code' => (string) $head->code,
                'externalId' => (string) $head->externalId,
                'name' => (string) $head->name,
                'sortOrder' => (int) $head->sortOrder,
                'isFixed' => (bool) $head->isFixed,
                'status' => (string) $head->status,
                'isActive' => $head->status === 'active',
                'tierLevel' => HrmsOrganogram::LEVEL_HEAD,
                'tierId' => (int) $head->id,
            ], $now);
            $headOfficeIdsByTier[(int) $head->id] = $officeId;
        }

        $roOfficeIdsByTier = [];

        foreach (DB::table('hrms_org_regional_offices')->orderBy('id')->get() as $ro) {
            $parentOfficeId = $headOfficeIdsByTier[(int) $ro->headId] ?? null;
            $officeId = $this->upsertOffice([
                'type' => HrmsOfficeScope::REGIONAL_OFFICE,
                'parentId' => $parentOfficeId,
                'code' => (string) $ro->code,
                'externalId' => (string) $ro->externalId,
                'name' => (string) $ro->name,
                'sortOrder' => (int) $ro->sortOrder,
                'isFixed' => (bool) $ro->isFixed,
                'status' => (string) $ro->status,
                'isActive' => $ro->status === 'active',
                'tierLevel' => HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                'tierId' => (int) $ro->id,
            ], $now);
            $roOfficeIdsByTier[(int) $ro->id] = $officeId;
        }

        foreach (DB::table('hrms_org_sub_offices')->orderBy('id')->get() as $so) {
            $parentOfficeId = $roOfficeIdsByTier[(int) $so->regionalOfficeId] ?? null;
            $this->upsertOffice([
                'type' => HrmsOfficeScope::SUB_OFFICE,
                'parentId' => $parentOfficeId,
                'code' => (string) $so->code,
                'externalId' => (string) $so->externalId,
                'name' => (string) $so->name,
                'sortOrder' => (int) $so->sortOrder,
                'isFixed' => (bool) $so->isFixed,
                'status' => (string) $so->status,
                'isActive' => $so->status === 'active',
                'tierLevel' => HrmsOrganogram::LEVEL_SUB_OFFICE,
                'tierId' => (int) $so->id,
            ], $now);
        }

        // Soft-deactivate legacy catalog rows that are not linked to organogram tiers
        // (keeps posts.centreId intact; they remain queryable but marked inactive when duplicated).
        $linkedIds = DB::table('hrms_offices')
            ->whereNotNull('tierLevel')
            ->whereNotNull('tierId')
            ->pluck('id')
            ->all();

        // Do not deactivate legacy rows — posts still reference them.
        // Only ensure their type enum is canonical (already done above).
        unset($linkedIds);
    }

    /**
     * Prefer matching an existing unlinked legacy row by code so posts.centreId stays valid.
     *
     * @param  array<string, mixed>  $payload
     */
    private function upsertOffice(array $payload, $now): int
    {
        $existingId = DB::table('hrms_offices')
            ->where('tierLevel', $payload['tierLevel'])
            ->where('tierId', $payload['tierId'])
            ->value('id');

        if (! $existingId) {
            $aliasCodes = $this->legacyCodeAliases((string) $payload['externalId'], (string) $payload['code']);
            foreach ($aliasCodes as $aliasCode) {
                $existingId = DB::table('hrms_offices')
                    ->whereNull('tierId')
                    ->where('code', $aliasCode)
                    ->value('id');
                if ($existingId) {
                    break;
                }
            }
        }

        if (! $existingId) {
            $codeNorm = strtoupper(str_replace(['-', ' '], '_', (string) $payload['code']));
            $existingId = DB::table('hrms_offices')
                ->whereNull('tierId')
                ->where(function ($q) use ($payload, $codeNorm): void {
                    $q->where('code', $payload['code'])
                        ->orWhereRaw("UPPER(REPLACE(REPLACE(code, '-', '_'), ' ', '_')) = ?", [$codeNorm])
                        ->orWhere('externalId', $payload['externalId']);
                })
                ->value('id');
        }

        $data = [
            'parentId' => $payload['parentId'],
            'externalId' => $payload['externalId'],
            'name' => $payload['name'],
            'type' => $payload['type'],
            'sortOrder' => $payload['sortOrder'],
            'isFixed' => $payload['isFixed'] ? 1 : 0,
            'status' => $payload['status'],
            'isActive' => $payload['isActive'] ? 1 : 0,
            'tierLevel' => $payload['tierLevel'],
            'tierId' => $payload['tierId'],
            'updatedAt' => $now,
        ];

        if ($existingId) {
            // Keep legacy codes on rematched rows so posts.centreId / seed lookups stay stable.
            $existingCode = DB::table('hrms_offices')->where('id', $existingId)->value('code');
            if (! filled($existingCode)) {
                $data['code'] = $payload['code'];
            }
            DB::table('hrms_offices')->where('id', $existingId)->update($data);

            return (int) $existingId;
        }

        return (int) DB::table('hrms_offices')->insertGetId([
            ...$data,
            'code' => $payload['code'],
            'provinceId' => null,
            'createdAt' => $now,
        ]);
    }

    /**
     * @return list<string>
     */
    private function legacyCodeAliases(string $externalId, string $code): array
    {
        $byExternal = [
            'org-head' => ['NAVTTC_HQS', 'HQ', 'HEAD-ED'],
            'org-ro-ict' => ['RO_ISLAMABAD', 'RO-ICT', 'RO_ICT'],
            'org-ro-karachi' => ['RO_KARACHI', 'RO-KARACHI'],
            'org-ro-lahore' => ['RO_LAHORE', 'RO-LAHORE'],
            'org-ro-peshawar' => ['RO_PESHAWAR', 'RO-PESHAWAR'],
            'org-ro-quetta' => ['RO_QUETTA', 'RO-QUETTA'],
            'org-so-gb-ajk' => ['RO_GB', 'SO-GB-AJK', 'SO_GB_AJK'],
            'org-so-larkana' => ['RO_LARKANA', 'SO-LARKANA', 'SO_LARKANA'],
            'org-so-multan' => ['RO_MULTAN', 'SO-MULTAN', 'SO_MULTAN'],
            'org-so-fata' => ['RO_FATA', 'SO-FATA', 'SO_FATA'],
            'org-so-gawadar' => ['RO_GWADAR', 'SO-GAWADAR', 'SO_GAWADAR', 'SO-GWADAR'],
        ];

        $aliases = $byExternal[$externalId] ?? [];
        $aliases[] = $code;
        $aliases[] = strtoupper(str_replace('-', '_', $code));

        return array_values(array_unique($aliases));
    }
};
