<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthFootnote;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Import Master Data snapshot into hrms_sanctioned_strengths*.
 * Inserts only missing cadre / footnote rows (by sortOrder / body).
 */
class HrmsSanctionedStrengthCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            $this->command?->warn('HrmsSanctionedStrengthCatalogSeeder: catalog tables missing — run migrations first.');

            return;
        }

        $imported = $this->importMissingCatalogRows();

        if ($imported > 0) {
            $this->command?->info("HrmsSanctionedStrengthCatalogSeeder: added {$imported} missing cadre row(s).");
        } else {
            $this->command?->info('HrmsSanctionedStrengthCatalogSeeder: catalog rows already present.');
        }
    }

    /**
     * Insert snapshot rows that are not already present.
     * Cadre match key: sortOrder (sheet serial).
     */
    private function importMissingCatalogRows(): int
    {
        $path = database_path('seeders/data/navttc_sanctioned_strength_data_check.php');
        if (! is_file($path)) {
            $this->command?->warn('HrmsSanctionedStrengthCatalogSeeder: snapshot file missing.');

            return 0;
        }

        /** @var array<string, mixed> $snapshot */
        $snapshot = require $path;
        $now = now();
        $imported = 0;

        DB::transaction(function () use ($snapshot, $now, &$imported): void {
            $regularTypeId = HrmsEmployeeType::query()
                ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
                ->value('id');
            $regularTypeId = $regularTypeId ? (int) $regularTypeId : null;

            // Legacy NAVTTC sheet rows belong to the Regular employment type.
            if ($regularTypeId !== null && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                HrmsSanctionedStrength::query()
                    ->whereNull('employeeTypeId')
                    ->update(['employeeTypeId' => $regularTypeId]);
            }

            $existingQuery = HrmsSanctionedStrength::query();
            if ($regularTypeId !== null && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                $existingQuery->where('employeeTypeId', $regularTypeId);
            }
            $existingSortOrders = $existingQuery
                ->pluck('sortOrder')
                ->map(fn ($v): int => (int) $v)
                ->all();
            $existingSortLookup = array_fill_keys($existingSortOrders, true);

            foreach ($snapshot['rows'] ?? [] as $row) {
                if (($row['rowType'] ?? '') !== 'data') {
                    continue;
                }

                $sortOrder = (int) ($row['serial'] ?? 0);
                $postName = trim((string) ($row['postName'] ?? ''));
                if ($sortOrder <= 0 || $postName === '') {
                    continue;
                }

                if (isset($existingSortLookup[$sortOrder])) {
                    continue;
                }

                $designationId = $this->resolveRegularDesignationId($postName);

                $payload = [
                    'designationId' => $designationId,
                    'sanctioned' => max(0, (int) ($row['sanctioned'] ?? 0)),
                    'remarks' => $row['remarks'] ?? null,
                    'sortOrder' => $sortOrder,
                    'status' => 'active',
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
                if ($regularTypeId !== null && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                    $payload['employeeTypeId'] = $regularTypeId;
                    $payload['projectId'] = null;
                }

                HrmsSanctionedStrength::query()->create($payload);

                $existingSortLookup[$sortOrder] = true;
                $imported++;
            }

            if (Schema::hasTable('hrms_sanctioned_strength_footnotes')) {
                $existingFootnotes = HrmsSanctionedStrengthFootnote::query()
                    ->pluck('body')
                    ->map(fn ($v): string => mb_strtolower(trim((string) $v)))
                    ->all();
                $footnoteLookup = array_fill_keys($existingFootnotes, true);
                $fnSort = (int) HrmsSanctionedStrengthFootnote::query()->max('sortOrder');

                foreach ($snapshot['footnotes'] ?? [] as $body) {
                    $text = trim((string) $body);
                    if ($text === '') {
                        continue;
                    }

                    $key = mb_strtolower($text);
                    if (isset($footnoteLookup[$key])) {
                        continue;
                    }

                    $fnSort++;
                    HrmsSanctionedStrengthFootnote::query()->create([
                        'body' => $text,
                        'sortOrder' => $fnSort,
                        'status' => 'active',
                        'createdAt' => $now,
                        'updatedAt' => $now,
                    ]);
                    $footnoteLookup[$key] = true;
                }
            }
        });

        return $imported;
    }

    private function resolveRegularDesignationId(string $postName): int
    {
        $key = mb_strtolower(trim($postName));
        $regularTypeId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
            ->value('id');

        $query = HrmsDesignation::query()->whereRaw('LOWER(TRIM(name)) = ?', [$key]);
        if ($regularTypeId) {
            $existing = (clone $query)->where('employeeTypeId', (int) $regularTypeId)->orderBy('id')->value('id');
            if ($existing) {
                return (int) $existing;
            }
        }

        $existing = $query->orderBy('id')->value('id');
        if ($existing) {
            return (int) $existing;
        }

        $created = HrmsDesignation::query()->create([
            'name' => mb_substr($postName, 0, 100),
            'status' => 'active',
            'employeeTypeId' => $regularTypeId ? (int) $regularTypeId : null,
        ]);

        return (int) $created->getKey();
    }
}
