<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOrganogram;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class ImportHrmsDesignationsFromXls extends Command
{
    protected $signature = 'hrms:import-designations-xls
        {--file= : Absolute path to .xls file}
        {--sheet=MasterList : Sheet name to import}
        {--dry-run : Parse and preview mapping without writing}
        {--limit=0 : Limit rows for testing (0 = all)}';

    protected $description = 'Import HRMS designations from XLS and preview tree mapping.';

    public function handle(): int
    {
        $file = trim((string) ($this->option('file') ?: ''));
        if ($file === '') {
            $this->error('Please pass --file with an absolute XLS path.');

            return self::FAILURE;
        }

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $sheet = trim((string) ($this->option('sheet') ?: 'MasterList'));
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));

        $reader = IOFactory::createReaderForFile($file);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheet]);
        $reader->setReadFilter(new class implements IReadFilter
        {
            public function readCell($columnAddress, $row, $worksheetName = ''): bool
            {
                // We only need first columns of staff sheets.
                return $row <= 5000 && in_array($columnAddress, range('A', 'H'), true);
            }
        });

        $spreadsheet = $reader->load($file);
        $ws = $spreadsheet->getSheet(0);

        $header = $ws->rangeToArray('A1:H1', null, true, true, true)[1] ?? [];
        $designationCol = $this->findHeaderColumn($header, ['sanctioned post /designation', 'designation', 'actual post / designation']);
        $sectionCol = $this->findHeaderColumn($header, ['section/field', 'section']);
        $bpsCol = $this->findHeaderColumn($header, ['bps', 'scale']);

        if (! $designationCol || ! $sectionCol) {
            $this->error("Could not detect required columns in sheet '{$sheet}'.");
            $this->line('Detected headers: '.implode(' | ', array_filter(array_map(
                static fn ($k, $v) => $v ? "{$k}:{$v}" : null,
                array_keys($header),
                $header
            ))));

            return self::FAILURE;
        }

        $hqDepartmentId = (int) HrmsDepartment::query()->where('code', 'HQ')->value('id');
        if (! $hqDepartmentId) {
            $hqDepartmentId = (int) HrmsDepartment::query()->oldest('id')->value('id');
        }
        if (! $hqDepartmentId) {
            $this->error('No department found for fallback mapping. Create departments first.');

            return self::FAILURE;
        }

        // Optional: exact name mapping for when Excel value matches org-unit section name.
        $sections = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->with(['parent.parent'])
            ->get();

        $sectionIndex = [];
        foreach ($sections as $section) {
            $sectionIndex[$this->normalize((string) $section->name)] = $section;
        }

        // Ensure NAVTTC departments exist so regex resolution always returns a valid departmentId.
        $departments = $this->ensureNavttcDepartments();

        // Debug: check whether org tree section units store legacyDepartmentId at all.
        $totalSectionUnits = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->count();
        $nonNullLegacyDeptIdsCount = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->whereNotNull('legacyDepartmentId')
            ->count();

        $distinctLegacyDeptIds = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->whereNotNull('legacyDepartmentId')
            ->distinct()
            ->limit(20)
            ->pluck('legacyDepartmentId')
            ->all();

        $this->info(sprintf(
            'Org section units: total=%d, legacyDepartmentId!=NULL=%d, sample legacyDepartmentIds=[%s]',
            $totalSectionUnits,
            $nonNullLegacyDeptIdsCount,
            implode(',', $distinctLegacyDeptIds)
        ));

        $totalWingUnits = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_WING)
            ->count();
        $nonNullWingLegacyDeptIdsCount = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_WING)
            ->whereNotNull('legacyDepartmentId')
            ->count();
        $distinctWingLegacyDeptIds = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_WING)
            ->whereNotNull('legacyDepartmentId')
            ->distinct()
            ->limit(20)
            ->pluck('legacyDepartmentId')
            ->all();

        $this->info(sprintf(
            'Org wing units: total=%d, legacyDepartmentId!=NULL=%d, sample legacyDepartmentIds=[%s]',
            $totalWingUnits,
            $nonNullWingLegacyDeptIdsCount,
            implode(',', $distinctWingLegacyDeptIds)
        ));

        $highest = $ws->getHighestDataRow();
        $seen = [];
        $rows = [];
        $importedRows = 0;

        for ($r = 2; $r <= $highest; $r++) {
            if ($limit > 0 && $importedRows >= $limit) {
                break;
            }

            $designationName = trim((string) ($ws->getCell($designationCol.$r)->getCalculatedValue() ?? ''));
            if ($designationName === '' || strtolower($designationName) === 'designation') {
                continue;
            }

            $sectionName = trim((string) ($ws->getCell($sectionCol.$r)->getCalculatedValue() ?? ''));
            $bpsRaw = $bpsCol ? trim((string) ($ws->getCell($bpsCol.$r)->getCalculatedValue() ?? '')) : '';
            $level = $bpsRaw !== '' ? ('BPS '.$bpsRaw) : null;

            $mappedSection = $sectionIndex[$this->normalize($sectionName)] ?? null;
            $departmentId = $mappedSection?->legacyDepartmentId ?: $this->resolveDepartmentId($sectionName, $level, $departments, $hqDepartmentId);
            $uniq = strtolower($designationName).'|'.$departmentId;
            if (isset($seen[$uniq])) {
                continue;
            }
            $seen[$uniq] = true;

            // Derive placement from org tree.
            // In your unified org units table, `legacyDepartmentId` is currently NULL
            // for both wings and sections (tier sync doesn't persist it for unified units).
            // So we map wing by wing.name/code matching the resolved department.
            $wing = null;
            $department = HrmsDepartment::query()->find((int) $departmentId);
            $wingQuery = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_WING)
                ->with('parent');

            if ($department) {
                $wingQuery->where(function ($q) use ($department): void {
                    $q->where('name', $department->name)
                        ->orWhere('name', 'LIKE', '%'.$department->name.'%')
                        ->orWhere('code', $department->code)
                        ->orWhere('name', 'LIKE', '%'.($department->code ?? '').'%');
                });
            }

            $wing = $wingQuery->orderBy('sortOrder')->orderBy('name')->first();

            $headUnit = $wing?->parent;

            $sectionUnit = null;
            if ($wing) {
                $sectionUnit = HrmsOrgUnit::query()
                    ->where('level', HrmsOrganogram::LEVEL_SECTION)
                    ->where('parentId', (int) $wing->id)
                    ->orderBy('sortOrder')
                    ->orderBy('name')
                    ->first();
            }

            $rows[] = [
                'designation' => mb_substr($designationName, 0, 100),
                'level' => $level,
                'source_section' => $sectionName !== '' ? $sectionName : '—',
                'department_id' => $departmentId,
                'head' => $headUnit?->name ?? '—',
                'wing' => $wing?->name ?? '—',
                'section' => $sectionUnit?->name ?? '—',
                'org_section_id' => $sectionUnit?->id,
                'mapped' => ($wing && $sectionUnit) ? 'yes' : 'no',
            ];
            $importedRows++;
        }

        if ($rows === []) {
            $this->warn("No designation rows parsed from sheet '{$sheet}'.");

            return self::SUCCESS;
        }

        $mappedCount = count(array_filter($rows, static fn (array $x): bool => $x['mapped'] === 'yes'));
        $this->info(sprintf(
            'Parsed %d unique designation rows (%d mapped to section tree, %d fallback).',
            count($rows),
            $mappedCount,
            count($rows) - $mappedCount
        ));

        $this->table(
            ['Designation', 'Level', 'Source Section', 'DeptId', 'Head', 'Wing', 'Section', 'Mapped'],
            array_map(static fn (array $x): array => [
                $x['designation'],
                $x['level'] ?? '—',
                $x['source_section'],
                (string) ($x['department_id'] ?? '—'),
                $x['head'],
                $x['wing'],
                $x['section'],
                $x['mapped'],
            ], array_slice($rows, 0, 25))
        );

        if ($dryRun) {
            $this->comment('Dry run enabled: no database changes made.');

            return self::SUCCESS;
        }

        $created = 0;
        $updated = 0;
        foreach ($rows as $row) {
            $existing = HrmsDesignation::query()
                ->where('departmentId', $row['department_id'])
                ->where('name', $row['designation'])
                ->first();

            if ($existing) {
                $existing->level = $row['level'];
                $existing->status = 'active';
                $existing->save();
                $updated++;
            } else {
                HrmsDesignation::query()->create([
                    'name' => $row['designation'],
                    'departmentId' => $row['department_id'],
                    'level' => $row['level'],
                    'status' => 'active',
                ]);
                $created++;
            }
        }

        $this->info("Import complete. Created: {$created}, Updated: {$updated}.");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  list<string>  $candidates
     */
    private function findHeaderColumn(array $header, array $candidates): ?string
    {
        foreach ($header as $col => $label) {
            $norm = $this->normalize((string) $label);
            foreach ($candidates as $c) {
                if (str_contains($norm, $this->normalize($c))) {
                    return (string) $col;
                }
            }
        }

        return null;
    }

    private function normalize(string $value): string
    {
        $value = strtolower(trim($value));
        $value = str_replace(["\n", "\r", "\t"], ' ', $value);
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return trim($value);
    }

    /**
     * @return array<string, HrmsDepartment>
     */
    private function ensureNavttcDepartments(): array
    {
        $defs = [
            'HQ' => ['name' => 'NAVTTC HQs', 'code' => 'HQ'],
            'PD' => ['name' => 'Planning & Development', 'code' => 'PD'],
            'AF' => ['name' => 'Administration & Finance', 'code' => 'AF'],
            'AC' => ['name' => 'Accreditation & Certification', 'code' => 'AC'],
            'SC' => ['name' => 'Standards & Curriculum', 'code' => 'SC'],
        ];

        $out = [];
        foreach ($defs as $key => $def) {
            $out[$key] = HrmsDepartment::query()->firstOrCreate(
                ['code' => $def['code']],
                ['name' => $def['name'], 'status' => 'active'],
            );
        }

        return $out;
    }

    /**
     * Decide legacy departmentId from Excel "Section/Field" using regex.
     *
     * This matches the rules used by `HrmsNavttcMasterDesignationsSeeder`.
     */
    private function resolveDepartmentId(
        string $sectionField,
        ?string $level,
        array $departments,
        int $hqDeptId,
    ): int {
        $t = strtolower($sectionField);

        if (preg_match('/\b(pd&a|p&bd|planning|nsis|m&e|innovation|project appraisal)\b/', $t)) {
            return (int) $departments['PD']->id;
        }
        if (preg_match('/\b(finance|accounts|admin|hr|estate|a&f|procurement|audit)\b/', $t)) {
            return (int) $departments['AF']->id;
        }
        if (preg_match('/\b(accreditation|certification|affiliation|registration|quality)\b/', $t)) {
            return (int) $departments['AC']->id;
        }
        if (preg_match('/\b(curricula|standards|s&c|assessment|trade|ttb|training)\b/', $t)) {
            return (int) $departments['SC']->id;
        }

        return $hqDeptId;
    }
}
