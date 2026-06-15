<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AmsHrQualification;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgRegionalOffice;

/**
 * Employee report filter options derived from Master Data "data check" sheet.
 */
final class HrmsEmployeeReportFilterCatalog
{
    /**
     * @return list<array{id: string, name: string}>
     */
    public static function postNameOptions(): array
    {
        $seen = [];
        $options = [];

        foreach (HrmsSanctionedStrengthDataCheck::tableRows() as $row) {
            if (($row['rowType'] ?? '') !== 'data') {
                continue;
            }

            $name = trim((string) ($row['postName'] ?? ''));
            if ($name === '' || in_array($name, ['Total', 'Grand Total'], true)) {
                continue;
            }

            $key = strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $options[] = ['id' => $name, 'name' => $name];
        }

        usort($options, fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function bpsBandOptions(): array
    {
        $seen = [];
        $options = [];

        foreach (HrmsSanctionedStrengthDataCheck::tableRows() as $row) {
            if (($row['rowType'] ?? '') !== 'data') {
                continue;
            }

            $band = trim((string) ($row['bps'] ?? ''));
            if ($band === '') {
                continue;
            }

            if (isset($seen[$band])) {
                continue;
            }

            $seen[$band] = true;
            $options[] = ['id' => $band, 'name' => __('BPS :band', ['band' => $band])];
        }

        usort($options, fn (array $a, array $b): int => strnatcasecmp($a['id'], $b['id']));

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function appointmentModeOptions(): array
    {
        return HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get()
            ->map(fn (HrmsEmployeeType $type): array => [
                'id' => (string) $type->code,
                'name' => $type->formLabel,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function centreOptions(): array
    {
        $options = [
            ['id' => 'hq', 'name' => __('NAVTTC HQs')],
        ];

        foreach (HrmsOrgRegionalOffice::query()->orderBy('name')->get(['id', 'name']) as $office) {
            $options[] = [
                'id' => (string) $office->id,
                'name' => (string) $office->name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function genderOptions(): array
    {
        $options = [
            ['id' => '', 'name' => __('All genders')],
        ];
        $seen = [];

        foreach (HrmsEmployee::query()
            ->whereNotNull('gender')
            ->where('gender', '!=', '')
            ->distinct()
            ->orderBy('gender')
            ->pluck('gender') as $gender) {
            $value = strtolower(trim((string) $gender));
            if ($value === '' || isset($seen[$value])) {
                continue;
            }

            $seen[$value] = true;
            $options[] = [
                'id' => $value,
                'name' => ucfirst($value),
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function qualificationOptions(): array
    {
        $options = [];
        $seen = [];

        foreach (AmsHrQualification::query()->orderBy('name')->get(['id', 'name']) as $qualification) {
            $name = trim((string) $qualification->name);
            if ($name === '') {
                continue;
            }

            $key = strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $options[] = [
                'id' => (string) $qualification->id,
                'name' => $name,
            ];
        }

        return $options;
    }

    public static function bpsMatchesBand(?int $bps, string $band): bool
    {
        if ($bps === null) {
            return false;
        }

        $band = trim($band);
        if ($band === '') {
            return false;
        }

        if (str_contains($band, '/')) {
            $parts = array_map('intval', explode('/', $band, 2));
            $min = min($parts[0], $parts[1] ?? $parts[0]);
            $max = max($parts[0], $parts[1] ?? $parts[0]);

            return $bps >= $min && $bps <= $max;
        }

        if (preg_match('/^\d+$/', $band)) {
            return $bps === (int) $band;
        }

        return false;
    }

    public static function bpsMatchesAnyBand(?int $bps, array $bands): bool
    {
        if ($bps === null || $bands === []) {
            return false;
        }

        foreach ($bands as $band) {
            if (self::bpsMatchesBand($bps, (string) $band)) {
                return true;
            }
        }

        return false;
    }

    public static function postMatchesSelection(string $designationName, string $postName): bool
    {
        $designation = self::normalizeLabel($designationName);
        $post = self::normalizeLabel($postName);

        if ($designation === '' || $post === '') {
            return false;
        }

        if ($designation === $post) {
            return true;
        }

        if (str_contains($designation, $post)) {
            return self::postPatternMatches($designation, $post);
        }

        return false;
    }

    /**
     * @param  list<string>  $selectedPosts
     */
    public static function postMatchesAny(string $designationName, array $selectedPosts): bool
    {
        if ($selectedPosts === []) {
            return true;
        }

        foreach ($selectedPosts as $post) {
            if (self::postMatchesSelection($designationName, (string) $post)) {
                return true;
            }
        }

        return false;
    }

    public static function resolveEmployeeBps(HrmsEmployee $employee): ?int
    {
        $fromDesignation = HrmsNavttcRoleLevels::parseBpsFromLevel($employee->designation?->level);
        if ($fromDesignation !== null) {
            return $fromDesignation;
        }

        $role = HrmsNavttcRoleLevels::get($employee->roleLevelCode);
        if ($role !== null) {
            return (int) $role['bps'];
        }

        return null;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<HrmsEmployee>  $query
     * @param  list<string>  $bands
     */
    public static function applyBpsBandFilters($query, array $bands): void
    {
        if ($bands === []) {
            return;
        }

        $query->where(function ($outer) use ($bands): void {
            foreach ($bands as $band) {
                $outer->orWhere(function ($inner) use ($band): void {
                    self::applySingleBpsBandConstraint($inner, (string) $band);
                });
            }
        });
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<HrmsEmployee>  $query
     */
    private static function applySingleBpsBandConstraint($query, string $band): void
    {
        $band = trim($band);
        if ($band === '') {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where(function ($q) use ($band): void {
            $q->whereHas('designation', function ($designationQuery) use ($band): void {
                self::applyDesignationLevelBpsConstraint($designationQuery, $band);
            });

            $roleCodes = array_values(array_filter(
                self::roleLevelCodesMatchingBands([$band]),
                static fn (string $code): bool => ! in_array($code, [
                    HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
                    HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                ], true),
            ));
            if ($roleCodes === []) {
                return;
            }

            $q->orWhere(function ($roleQuery) use ($roleCodes): void {
                $roleQuery
                    ->whereIn('roleLevelCode', $roleCodes)
                    ->where(function ($withoutDesignationBps): void {
                        $withoutDesignationBps
                            ->whereNull('designationId')
                            ->orWhereHas('designation', function ($designationQuery): void {
                                $designationQuery->where(function ($levelQuery): void {
                                    $levelQuery
                                        ->whereNull('level')
                                        ->orWhere('level', '');
                                });
                            });
                    });
            });
        });
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\HrmsDesignation>  $query
     */
    private static function applyDesignationLevelBpsConstraint($query, string $band): void
    {
        if (str_contains($band, '/')) {
            $parts = array_map('intval', explode('/', $band, 2));
            $min = min($parts[0], $parts[1] ?? $parts[0]);
            $max = max($parts[0], $parts[1] ?? $parts[0]);

            $query->where(function ($levelQuery) use ($min, $max): void {
                for ($bps = $min; $bps <= $max; $bps++) {
                    $levelQuery->orWhere('level', 'like', '%BPS '.$bps.'%');
                }
            });

            return;
        }

        if (preg_match('/^\d+$/', $band)) {
            $query->where('level', 'like', '%BPS '.(int) $band.'%');
        }
    }

    public static function appointmentModeLabel(HrmsEmployee $employee): string
    {
        $type = $employee->employeeType;
        if (! $type instanceof HrmsEmployeeType) {
            return '—';
        }

        return filled($type->name) ? (string) $type->name : $type->categoryLabel();
    }

    public static function centreLabel(HrmsEmployee $employee): string
    {
        if ($employee->orgRegionalOffice) {
            return (string) $employee->orgRegionalOffice->name;
        }

        if (filled($employee->orgRegionalOfficeId)) {
            return __('Regional office');
        }

        return __('NAVTTC HQs');
    }

    public static function bpsLabel(HrmsEmployee $employee): string
    {
        $bps = self::resolveEmployeeBps($employee);

        return $bps !== null ? (string) $bps : '—';
    }

    /**
     * Resolve selected appointment filter values to employee-type codes.
     *
     * @param  list<string>  $selectedModes
     * @return list<string>
     */
    public static function appointmentTypeCodesForFilter(array $selectedModes): array
    {
        if ($selectedModes === []) {
            return [];
        }

        $legacySlugs = ['regular', 'deputation', 'contract', 'charge'];
        $codes = [];

        foreach ($selectedModes as $mode) {
            $key = strtolower(trim((string) $mode));

            if (in_array($key, $legacySlugs, true)) {
                $codes = array_merge($codes, match ($key) {
                    'regular' => ['regular', 'promotion'],
                    'deputation' => ['deputation'],
                    'contract' => ['pps_6_months', 'pps_1_year', 'pps_5_years', 'spps', 'short_term_expert'],
                    'charge' => ['acting_charge', 'additional_charge', 'current_charge', 'resource_person'],
                    default => [],
                });
            } else {
                $codes[] = $key;
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param  list<string>  $selectedPosts
     * @return list<int>
     */
    public static function designationIdsMatchingPosts(array $selectedPosts): array
    {
        if ($selectedPosts === []) {
            return [];
        }

        return HrmsDesignation::query()
            ->active()
            ->get(['id', 'name'])
            ->filter(fn (HrmsDesignation $designation): bool => self::postMatchesAny(
                (string) $designation->name,
                $selectedPosts,
            ))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $bands
     * @return list<string>
     */
    public static function roleLevelCodesMatchingBands(array $bands): array
    {
        if ($bands === []) {
            return [];
        }

        $codes = [];
        foreach (HrmsNavttcRoleLevels::all() as $code => $role) {
            if (self::bpsMatchesAnyBand((int) $role['bps'], $bands)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * @param  list<string>  $bands
     * @return list<int>
     */
    public static function designationIdsMatchingBands(array $bands): array
    {
        if ($bands === []) {
            return [];
        }

        return HrmsDesignation::query()
            ->active()
            ->get(['id', 'level'])
            ->filter(function (HrmsDesignation $designation) use ($bands): bool {
                $bps = HrmsNavttcRoleLevels::parseBpsFromLevel($designation->level);

                return self::bpsMatchesAnyBand($bps, $bands);
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    private static function normalizeLabel(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return $value;
    }

    private static function postPatternMatches(string $designation, string $post): bool
    {
        return match ($post) {
            'director' => (bool) preg_match('/\bdirector\b/', $designation)
                && ! preg_match('/general|deputy|assistant|executive/', $designation),
            'director general' => (bool) preg_match('/director general|\bdg\b/', $designation)
                && ! preg_match('/deputy|assistant|executive/', $designation),
            'deputy director' => (bool) preg_match('/deputy director|dy\.?\s*director|\bdd\b/', $designation)
                && ! preg_match('/assistant/', $designation),
            'assistant director' => (bool) preg_match('/assistant director|\bad\b/', $designation),
            'executive director' => (bool) preg_match('/executive director/', $designation)
                && ! preg_match('/general|deputy|assistant/', $designation),
            'assistant' => ($designation === 'assistant' || str_starts_with($designation, 'assistant '))
                && ! preg_match('/director|general|deputy|executive|accounts|private/', $designation),
            default => str_contains($designation, $post),
        };
    }
}
