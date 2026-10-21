<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgWing;
use Illuminate\Database\Eloquent\Model;

/**
 * Presentation helpers for Organization view pages, built from tier tables
 * (tier tables only).
 */
final class HrmsOrgTierViewData
{
    /**
     * Ancestors from the top of the tree down to the direct parent.
     *
     * @return list<Model>
     */
    public static function ancestors(Model $record): array
    {
        $chain = match (true) {
            $record instanceof HrmsOrgRegionalOffice => [HrmsOrganogram::primaryHead()],
            $record instanceof HrmsOrgSubOffice => self::withAncestors($record->regionalOffice),
            $record instanceof HrmsOrgWing => self::wingBranchChain($record),
            $record instanceof HrmsOrgDirector => self::withAncestors($record->wing),
            $record instanceof HrmsOrgDeputyDirector => self::withAncestors($record->director),
            $record instanceof HrmsOrgAssistantDirector => self::withAncestors($record->deputyDirector),
            default => [],
        };

        return array_values(array_filter($chain, static fn ($row): bool => $row instanceof Model));
    }

    /**
     * Full organogram path (ancestor names › current name).
     */
    public static function hierarchyPath(Model $record): string
    {
        $parts = [];

        foreach (self::ancestors($record) as $ancestor) {
            if (filled($ancestor->name)) {
                $parts[] = (string) $ancestor->name;
            }
        }

        if (filled($record->name)) {
            $parts[] = (string) $record->name;
        }

        return implode(' › ', $parts);
    }

    /**
     * Named placement fields (Head / Regional Office / Sub Office / Wing / Director / Deputy Director).
     *
     * @return list<array{label: string, value: string}>
     */
    public static function placementFields(Model $record): array
    {
        $ancestors = self::ancestors($record);
        $hasBranch = collect($ancestors)->contains(
            fn (Model $row): bool => in_array(HrmsOrganogram::levelForRecord($row), [
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                HrmsOrganogram::LEVEL_SUB_OFFICE,
            ], true)
        );

        $fields = [];

        foreach ($ancestors as $ancestor) {
            $level = HrmsOrganogram::levelForRecord($ancestor);

            // Regional / Sub placements show their branch only (Head is implied above them).
            if ($level === HrmsOrganogram::LEVEL_HEAD
                && $hasBranch
                && ! $record instanceof HrmsOrgRegionalOffice) {
                continue;
            }

            if ($level === null || ! filled($ancestor->name)) {
                continue;
            }

            $fields[] = [
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? ucfirst($level),
                'value' => (string) $ancestor->name,
            ];
        }

        return $fields;
    }

    /**
     * @return array{designation: ?string, department: ?string}
     */
    public static function designationAndDepartment(Model $record): array
    {
        $level = HrmsOrganogram::levelForRecord($record);

        if (! self::usesDesignationDepartment($level)) {
            return [
                'designation' => null,
                'department' => filled($record->name) ? (string) $record->name : null,
            ];
        }

        $record->loadMissing(['designation:id,name', 'department:id,name']);

        return [
            'designation' => filled($record->designation?->name) ? (string) $record->designation->name : null,
            'department' => filled($record->department?->name)
                ? (string) $record->department->name
                : (filled($record->name) ? (string) $record->name : null),
        ];
    }

    /**
     * "Designation (Department)" label for Head / Wing / Director / DD / AD tier rows.
     */
    public static function designationDepartmentLabel(Model $record): string
    {
        $level = HrmsOrganogram::levelForRecord($record);

        if (! self::usesDesignationDepartment($level)) {
            return filled($record->name) ? (string) $record->name : '—';
        }

        $parts = self::designationAndDepartment($record);
        $designation = $parts['designation'];
        $department = $parts['department'];

        return match (true) {
            filled($designation) && filled($department) => $designation.' ('.$department.')',
            filled($designation) => (string) $designation,
            filled($department) => (string) $department,
            default => '—',
        };
    }

    /**
     * Active children rendered on the view page.
     *
     * @return list<array{record: Model, level: string, label: string}>
     */
    public static function activeChildren(Model $record): array
    {
        $children = match (true) {
            $record instanceof HrmsOrgHead => self::headChildren($record),
            $record instanceof HrmsOrgRegionalOffice => collect()
                ->merge($record->subOffices()->active()->orderBy('sortOrder')->orderBy('id')->get())
                ->merge($record->wings()->active()->whereNull('subOfficeId')->orderBy('sortOrder')->orderBy('id')->get()),
            $record instanceof HrmsOrgSubOffice => $record->wings()->active()->orderBy('sortOrder')->orderBy('id')->get(),
            $record instanceof HrmsOrgWing => $record->sections()->active()->orderBy('sortOrder')->orderBy('id')->get(),
            $record instanceof HrmsOrgDirector => $record->deputyDirectors()->active()->orderBy('sortOrder')->orderBy('id')->get(),
            $record instanceof HrmsOrgDeputyDirector => $record->assistantDirectors()->active()->orderBy('sortOrder')->orderBy('id')->get(),
            default => collect(),
        };

        $rows = [];

        foreach ($children as $child) {
            $level = HrmsOrganogram::levelForRecord($child);
            if ($level === null) {
                continue;
            }

            $rows[] = [
                'record' => $child,
                'level' => $level,
                'label' => self::designationDepartmentLabel($child),
            ];
        }

        return $rows;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Model>
     */
    private static function headChildren(HrmsOrgHead $head): \Illuminate\Support\Collection
    {
        $children = collect();

        if ((int) HrmsOrganogram::primaryHead()?->id === (int) $head->id) {
            $children = $children->merge(
                HrmsOrgRegionalOffice::query()->active()->orderBy('sortOrder')->orderBy('id')->get()
            );
        }

        return $children->merge(
            $head->wings()
                ->active()
                ->whereNull('regionalOfficeId')
                ->whereNull('subOfficeId')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get()
        );
    }

    /**
     * @return list<Model|null>
     */
    private static function withAncestors(?Model $parent): array
    {
        if (! $parent) {
            return [];
        }

        return array_merge(self::ancestors($parent), [$parent]);
    }

    /**
     * @return list<Model|null>
     */
    private static function wingBranchChain(HrmsOrgWing $wing): array
    {
        if (filled($wing->subOfficeId) && $wing->subOffice) {
            return self::withAncestors($wing->subOffice);
        }

        if (filled($wing->regionalOfficeId) && $wing->regionalOffice) {
            return self::withAncestors($wing->regionalOffice);
        }

        return [$wing->head ?? HrmsOrganogram::primaryHead()];
    }

    private static function usesDesignationDepartment(?string $level): bool
    {
        return in_array($level, [
            HrmsOrganogram::LEVEL_HEAD,
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true);
    }
}
