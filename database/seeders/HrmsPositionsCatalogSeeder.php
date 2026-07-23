<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployeeType;
use App\Models\HrmsPosition;
use App\Models\HrmsPositionProject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HrmsPositionsCatalogSeeder extends Seeder
{
    private const WORKBOOK = 'docs/HRMS_Positions_Catalog.xlsx';

    /** @var array<string, int> */
    private array $employeeTypeIds = [];

    public function run(): void
    {
        $path = base_path(self::WORKBOOK);
        if (! File::exists($path)) {
            $this->command?->warn('Positions workbook not found: '.self::WORKBOOK);

            return;
        }

        $this->employeeTypeIds = HrmsEmployeeType::query()
            ->whereIn('code', HrmsEmployeeType::EMPLOYMENT_DETAIL_CODES, 'and', false)
            ->pluck('id', 'code')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $workbook = IOFactory::load($path);

        DB::transaction(function () use ($workbook): void {
            $importedPositionIds = [];

            $importedPositionIds = array_merge(
                $importedPositionIds,
                $this->importRegular($workbook->getSheetByName('Regular Employees')),
                $this->importPsdp($workbook->getSheetByName('PSDP Employees')),
                $this->importSpps($workbook->getSheetByName('SPPS Employees')),
                [$this->ensureResourcePersonPosition()],
            );

            $this->importQuotas($workbook->getSheetByName('List of Quotas'));
            $this->importPostingSlots($workbook->getSheetByName('Section list for posting'));
            $this->bridgeLegacyDesignations();

            $importedPositionIds = array_values(array_unique(array_filter($importedPositionIds)));
            HrmsPosition::query()
                ->whereNotIn('id', $importedPositionIds, 'and')
                ->whereNotNull('sourceSheet')
                ->update(['status' => 'inactive']);
        });
    }

    /**
     * @return list<int>
     */
    private function importRegular(?Worksheet $sheet): array
    {
        if (! $sheet) {
            return [];
        }

        $positionIds = [];
        foreach ($sheet->toArray(null, true, true, false) as $row) {
            if (! is_numeric($row[0] ?? null) || ! filled($row[1] ?? null)) {
                continue;
            }

            $name = trim((string) $row[1]);
            $scale = filled($row[2] ?? null) ? 'BPS-'.trim((string) $row[2]) : null;
            $position = $this->upsertPosition(
                name: $name,
                category: 'regular',
                payScaleLabel: $scale,
                projectId: null,
                sortOrder: (int) $row[0],
                sourceSheet: $sheet->getTitle(),
            );

            $this->syncEmployeeTypes($position, ['regular', 'deputation']);
            $positionIds[] = (int) $position->id;
        }

        return $positionIds;
    }

    /**
     * @return list<int>
     */
    private function importPsdp(?Worksheet $sheet): array
    {
        if (! $sheet) {
            return [];
        }

        $rows = $sheet->toArray(null, true, true, false);
        $projectNames = [
            0 => $this->projectName((string) ($rows[0][0] ?? '')),
            4 => $this->projectName((string) ($rows[0][4] ?? '')),
        ];
        $projects = [];
        foreach ($projectNames as $column => $name) {
            if ($name !== '') {
                $projects[$column] = $this->upsertProject($name);
            }
        }

        $positionIds = [];
        foreach ($rows as $row) {
            foreach ([0 => [1, 2], 4 => [5, 6]] as $indexColumn => [$nameColumn, $scaleColumn]) {
                if (! is_numeric($row[$indexColumn] ?? null) || ! filled($row[$nameColumn] ?? null)) {
                    continue;
                }

                $project = $projects[$indexColumn] ?? null;
                if (! $project) {
                    continue;
                }

                $position = $this->upsertPosition(
                    name: trim((string) $row[$nameColumn]),
                    category: 'psdp',
                    payScaleLabel: filled($row[$scaleColumn] ?? null)
                        ? trim((string) $row[$scaleColumn])
                        : null,
                    projectId: (int) $project->id,
                    sortOrder: (int) $row[$indexColumn],
                    sourceSheet: $sheet->getTitle(),
                );

                $this->syncEmployeeTypes($position, ['contract', 'short_term_expert']);
                $positionIds[] = (int) $position->id;
            }
        }

        return $positionIds;
    }

    /**
     * @return list<int>
     */
    private function importSpps(?Worksheet $sheet): array
    {
        if (! $sheet) {
            return [];
        }

        $positionIds = [];
        foreach ($sheet->toArray(null, true, true, false) as $row) {
            if (! is_numeric($row[0] ?? null) || ! filled($row[1] ?? null)) {
                continue;
            }

            $position = $this->upsertPosition(
                name: trim((string) $row[1]),
                category: 'spps',
                payScaleLabel: filled($row[2] ?? null) ? trim((string) $row[2]) : null,
                projectId: null,
                sortOrder: (int) $row[0],
                sourceSheet: $sheet->getTitle(),
            );

            $this->syncEmployeeTypes($position, ['contract']);
            $positionIds[] = (int) $position->id;
        }

        return $positionIds;
    }

    private function ensureResourcePersonPosition(): int
    {
        $position = $this->upsertPosition(
            name: 'Resource Person',
            category: 'resource_person',
            payScaleLabel: null,
            projectId: null,
            sortOrder: 1,
            sourceSheet: 'Employee Form Fields',
        );

        $this->syncEmployeeTypes($position, ['resource_person']);

        return (int) $position->id;
    }

    private function importQuotas(?Worksheet $sheet): void
    {
        if (! $sheet) {
            return;
        }

        $seen = [];
        foreach ($sheet->toArray(null, true, true, false) as $row) {
            if (! is_numeric($row[0] ?? null) || ! filled($row[1] ?? null)) {
                continue;
            }

            $name = trim((string) $row[1]);
            $seen[] = $name;
            DB::table('hrms_quotas')->updateOrInsert(
                ['name' => $name],
                [
                    'sortOrder' => (int) $row[0],
                    'status' => 'active',
                    'updatedAt' => now(),
                    'createdAt' => now(),
                ],
            );
        }

        if ($seen !== []) {
            DB::table('hrms_quotas')->whereNotIn('name', $seen)->update(['status' => 'inactive']);
        }
    }

    private function importPostingSlots(?Worksheet $sheet): void
    {
        if (! $sheet) {
            return;
        }

        DB::table('hrms_posting_slots')->delete();
        $regularPositions = HrmsPosition::query()
            ->active()
            ->where('category', 'regular')
            ->get(['id', 'name']);

        $rows = [];
        foreach ($sheet->toArray(null, true, true, false) as $index => $row) {
            if ($index === 0 || ! filled($row[0] ?? null) || ! filled($row[2] ?? null)) {
                continue;
            }

            $sourceDesignation = trim((string) $row[2]);
            $section = trim((string) ($row[3] ?? ''));
            $position = $this->matchPosition($sourceDesignation, $regularPositions, $section);

            $rows[] = [
                'positionId' => $position?->id,
                'sourceDesignation' => $sourceDesignation,
                'placeOfPosting' => trim((string) $row[0]),
                'wingStation' => $this->nullableText($row[1] ?? null),
                'section' => $this->nullableText($row[3] ?? null),
                'furtherPostedIn' => $this->nullableText($row[4] ?? null),
                'status' => 'active',
                'createdAt' => now(),
                'updatedAt' => now(),
            ];
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('hrms_posting_slots')->insert($chunk);
        }
    }

    private function bridgeLegacyDesignations(): void
    {
        $regularPositions = HrmsPosition::query()
            ->active()
            ->where('category', 'regular')
            ->get(['id', 'name']);

        DB::table('hrms_designations')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->each(function (object $designation) use ($regularPositions): void {
                $position = $this->matchPosition((string) $designation->name, $regularPositions);
                if ($position) {
                    DB::table('hrms_designations')
                        ->where('id', $designation->id)
                        ->update(['positionId' => $position->id]);
                }
            });
    }

    private function upsertProject(string $name): HrmsPositionProject
    {
        $normalized = mb_strtolower(trim($name));
        $isShortTerm = str_contains($normalized, 'pmysdp')
            || str_contains($normalized, 'youth skill');

        $code = $isShortTerm ? 'PMYSDP' : 'SDP';
        $category = $isShortTerm
            ? HrmsPositionProject::CATEGORY_SHORT_TERM
            : HrmsPositionProject::CATEGORY_PSDP;

        return HrmsPositionProject::query()->updateOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'category' => $category,
                'status' => 'active',
            ],
        );
    }

    private function upsertPosition(
        string $name,
        string $category,
        ?string $payScaleLabel,
        ?int $projectId,
        int $sortOrder,
        string $sourceSheet,
    ): HrmsPosition {
        $sourceKey = hash('sha256', implode('|', [
            $sourceSheet,
            $projectId ?? '',
            $name,
            $payScaleLabel ?? '',
        ]));

        return HrmsPosition::query()->updateOrCreate(
            ['sourceKey' => $sourceKey],
            [
                'name' => $name,
                'category' => $category,
                'projectId' => $projectId,
                'payScaleLabel' => $payScaleLabel,
                'allowsTimeScale' => $category === 'regular',
                'sortOrder' => $sortOrder,
                'status' => 'active',
                'sourceSheet' => $sourceSheet,
            ],
        );
    }

    /**
     * @param  list<string>  $typeCodes
     */
    private function syncEmployeeTypes(HrmsPosition $position, array $typeCodes): void
    {
        $ids = collect($typeCodes)
            ->map(fn (string $code): ?int => $this->employeeTypeIds[$code] ?? null)
            ->filter()
            ->values()
            ->all();

        $position->employeeTypes()->syncWithoutDetaching($ids);
    }

    /**
     * @param  Collection<int, HrmsPosition>  $positions
     */
    private function matchPosition(
        string $name,
        Collection $positions,
        string $section = '',
    ): ?HrmsPosition {
        $normalized = $this->canonicalTitleForMatch($name, $section);

        return $positions->first(
            fn (HrmsPosition $position): bool => $this->canonicalTitleForMatch($position->name) === $normalized,
        );
    }

    private function canonicalTitleForMatch(string $value, string $section = ''): string
    {
        $normalized = $this->normalizeTitle($value);

        if (str_starts_with($normalized, 'assistant accounts officer') || str_starts_with($normalized, 'aao ')) {
            if (str_contains($normalized, 'accounts') || str_contains($this->normalizeTitle($section), 'accounts')) {
                return 'assistant accounts officer accounts';
            }

            return 'assistant accounts officer finance';
        }

        if (str_starts_with($normalized, 'director general')) {
            return 'director general';
        }

        if (str_starts_with($normalized, 'assistant director') || str_starts_with($normalized, 'ad ')) {
            return 'assistant director';
        }

        if (str_starts_with($normalized, 'deputy director') || str_starts_with($normalized, 'dd ')) {
            return 'deputy director';
        }

        if (str_starts_with($normalized, 'director ')) {
            return 'director';
        }

        if (str_starts_with($normalized, 'assistant private secretary') || $normalized === 'aps') {
            return 'aps';
        }

        if (str_starts_with($normalized, 'assistant ')) {
            return 'assistant';
        }

        return match ($normalized) {
            'sanitary worker' => 'sanitary workers',
            'librarian' => 'librarian building care taker',
            'hardward technician' => 'hardware technician',
            default => $normalized,
        };
    }

    private function normalizeTitle(string $value): string
    {
        $value = Str::lower(trim($value));
        $value = str_replace(['&', '/'], [' and ', ' '], $value);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $value));
    }

    private function projectName(string $value): string
    {
        return trim((string) preg_replace('/^Project Name:\s*/i', '', trim($value)));
    }

    private function nullableText(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
