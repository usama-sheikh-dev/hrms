<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use App\Models\HrmsPayScale;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use App\Support\HrmsPayScaleGrades;
use App\Support\NavttcHqHierarchy;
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

        $hqWingId = (int) (HrmsOrgWing::query()->orderBy('sortOrder')->orderBy('id')->value('id') ?? 0);
        if (! $hqWingId) {
            $this->error('No organogram wing found for fallback mapping. Seed wings first.');

            return self::FAILURE;
        }

        $sections = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->with(['parent.parent'])
            ->get();

        $sectionIndex = [];
        foreach ($sections as $section) {
            $sectionIndex[$this->normalize((string) $section->name)] = $section;
        }

        $wings = $this->resolveWingsByCode();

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
            $orgWingId = $mappedSection?->parent?->id
                ? (int) $mappedSection->parent->id
                : $this->resolveOrgWingId($sectionName, $level, $wings, $hqWingId);
            $uniq = strtolower($designationName).'|'.$orgWingId;
            if (isset($seen[$uniq])) {
                continue;
            }
            $seen[$uniq] = true;

            $wing = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_WING)
                ->whereKey($orgWingId)
                ->with('parent')
                ->first();

            if (! $wing) {
                $wing = HrmsOrgUnit::query()
                    ->where('level', HrmsOrganogram::LEVEL_WING)
                    ->where(function ($q) use ($orgWingId): void {
                        $q->whereKey($orgWingId);
                    })
                    ->with('parent')
                    ->first();
            }

            $headUnit = $wing?->parent;

            $sectionUnit = $mappedSection;
            if (! $sectionUnit && $wing) {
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
                'org_wing_id' => $orgWingId,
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
            ['Designation', 'Level', 'Source Section', 'WingId', 'Head', 'Wing', 'Section', 'Mapped'],
            array_map(static fn (array $x): array => [
                $x['designation'],
                $x['level'] ?? '—',
                $x['source_section'],
                (string) ($x['org_wing_id'] ?? '—'),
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
                ->where('name', $row['designation'])
                ->orderBy('id')
                ->first();

            $level = HrmsPayScaleGrades::normalize(trim((string) ($row['level'] ?? '')))
                ?? trim((string) ($row['level'] ?? ''));
            $typeId = HrmsEmployeeTypeCatalog::regularTypeId();
            $payScaleId = ($typeId !== null && $level !== '')
                ? HrmsPayScale::idForEmployeeTypeAndName($typeId, $level)
                : null;

            if ($existing) {
                if ($payScaleId) {
                    $existing->payScaleId = $payScaleId;
                }
                $existing->status = 'active';
                $existing->save();
                $updated++;
            } else {
                HrmsDesignation::query()->create([
                    'name' => $row['designation'],
                    'payScaleId' => $payScaleId,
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
     * @return array<string, int>
     */
    private function resolveWingsByCode(): array
    {
        $externalByKey = [
            'PD' => 'org-wing-pd',
            'AF' => 'org-wing-af',
            'AC' => 'org-wing-ac',
            'SC' => 'org-wing-sc',
        ];

        $out = [];
        foreach ($externalByKey as $key => $externalId) {
            $orgUnitId = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_WING)
                ->where('externalId', $externalId)
                ->value('id');
            $tierId = $orgUnitId
                ? HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $orgUnitId)
                : null;

            if (! $tierId) {
                $legacyKey = match ($key) {
                    'PD' => 'Director General (P&D)',
                    'AF' => 'Director General (A&F)',
                    'AC' => 'Director General (A&C)',
                    'SC' => 'Director General (S&C)',
                    default => null,
                };
                $tierId = $legacyKey
                    ? NavttcHqHierarchy::resolveWingModel($legacyKey)?->id
                    : null;
            }

            if ($tierId) {
                $out[$key] = (int) $tierId;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $wings
     */
    private function resolveOrgWingId(
        string $sectionField,
        ?string $level,
        array $wings,
        int $hqWingId,
    ): int {
        $t = strtolower($sectionField);

        if (preg_match('/\b(pd&a|p&bd|planning|nsis|m&e|innovation|project appraisal)\b/', $t)) {
            return $wings['PD'] ?? $hqWingId;
        }
        if (preg_match('/\b(finance|accounts|admin|hr|estate|a&f|procurement|audit)\b/', $t)) {
            return $wings['AF'] ?? $hqWingId;
        }
        if (preg_match('/\b(accreditation|certification|affiliation|registration|quality)\b/', $t)) {
            return $wings['AC'] ?? $hqWingId;
        }
        if (preg_match('/\b(curricula|standards|s&c|assessment|trade|ttb|training)\b/', $t)) {
            return $wings['SC'] ?? $hqWingId;
        }

        return $hqWingId;
    }
}
