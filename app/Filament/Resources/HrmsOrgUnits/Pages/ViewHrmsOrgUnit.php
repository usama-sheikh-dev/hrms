<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrgUnitLevelResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsOrgUnit extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;
    use ResolvesHrmsOrgUnitLevelResource;

    protected static string $resource = HrmsOrgWingResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var HrmsOrgUnit $unit */
        $unit = $this->getRecord();
        /** @var class-string<HrmsOrgUnitResource> $resourceClass */
        $resourceClass = static::getResource();

        if ($unit->level !== $resourceClass::organogramLevel()) {
            abort(404);
        }

        if (HrmsOrganogram::isNestedLevel($unit->level)) {
            HrmsOrganogram::assertRecordMatchesNestedRoute($unit);
        }
    }

    protected string $view = 'filament.resources.hrms.orgunits.view-hrms-org-unit';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsOrgUnit $unit */
        $unit = $this->record->load(['parent.parent.parent.parent', 'children' => fn ($q) => $q->where('status', 'active')->orderBy('name')]);
        /** @var class-string<HrmsOrgUnitResource> $resource */
        $resource = static::getResource();
        $childLevel = HrmsOrganogram::childLevelFor($unit->level);

        return [
            'unit' => $unit,
            'breadcrumbLabel' => $unit->name ?: 'View Unit',
            'sectionLabel' => HrmsOrganogram::LEVEL_LABELS[$unit->level] ?? 'Organogram',
            'listUrl' => $resource::listUrlForLevel(
                $unit->level,
                HrmsOrganogram::routeParametersForRecord($unit)
            ),
            'editUrl' => $resource::canEdit($unit)
                ? $resource::getUrl('edit', array_merge(
                    ['record' => $unit],
                    HrmsOrganogram::routeParametersForRecord($unit)
                ))
                : null,
            'ancestorChain' => HrmsOrganogram::ancestorChain($unit),
            'childLevelLabel' => $childLevel
                ? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$childLevel] ?? null)
                : null,
            'childLevelPluralLabel' => $childLevel
                ? (HrmsOrganogram::LEVEL_LABELS[$childLevel] ?? null)
                : null,
        ];
    }
}
