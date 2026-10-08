<?php

declare(strict_types=1);

namespace App\Support;

use Filament\Forms\Components\Select;

final class HrmsOfficeScopeOrgForm
{
    /**
     * Office type + regional / sub office fields shown first on the employee form.
     *
     * @return list<Select>
     */
    public static function employeeCascadeFields(): array
    {
        return self::cascadeFields(
            fn (): bool => true,
            resetHierarchy: true,
        );
    }

    /**
     * Office type + regional / sub office cascade fields for legacy org placement forms.
     *
     * @param  callable(callable): bool  $usesLegacyOrg
     * @return list<Select>
     */
    public static function cascadeFields(callable $usesLegacyOrg, bool $resetHierarchy = false): array
    {
        $headDefault = fn (): ?int => HrmsOrganogram::headUnitId();

        return [
            Select::make('officeScope')
                ->label(__('Office type'))
                ->options(collect(HrmsOfficeScope::organogramDropdownOptions())->pluck('name', 'id')->all())
                ->default(HrmsOfficeScope::HEAD_OFFICE)
                ->searchable()
                ->placeholder(__('Select office type'))
                ->live()
                ->dehydrated(false)
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get))
                ->afterStateUpdated(function (callable $set) use ($resetHierarchy): void {
                    $set('orgRegionalOfficeId', null);
                    $set('orgSubOfficeId', null);
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_REGIONAL_OFFICE);

                    if ($resetHierarchy) {
                        HrmsEmployeeOrgPlacement::clearHierarchySelections($set);
                    }
                }),

            Select::make('orgRegionalOfficeId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE])
                ->options(fn (): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                    $headDefault(),
                ))
                ->searchable()
                ->placeholder(__('Select :label', [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
                ]))
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && $get('officeScope') === HrmsOfficeScope::REGIONAL_OFFICE)
                ->afterStateUpdated(function (callable $set) use ($resetHierarchy): void {
                    $set('orgSubOfficeId', null);
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SUB_OFFICE);

                    if ($resetHierarchy) {
                        HrmsEmployeeOrgPlacement::clearHierarchySelections($set);
                    }
                }),

            Select::make('orgSubOfficeId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE])
                ->options(fn (): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SUB_OFFICE,
                    null,
                ))
                ->searchable()
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && $get('officeScope') === HrmsOfficeScope::SUB_OFFICE)
                ->afterStateUpdated(function (callable $set, mixed $state) use ($resetHierarchy): void {
                    $subOfficeId = filled($state) ? (int) $state : null;
                    $set(
                        'orgRegionalOfficeId',
                        $subOfficeId
                            ? HrmsEmployeeOrgPlacement::regionalOfficeIdForSubOffice($subOfficeId)
                            : null
                    );
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_WING);

                    if ($resetHierarchy) {
                        HrmsEmployeeOrgPlacement::clearHierarchySelections($set);
                    }
                }),
        ];
    }

    public static function wingParentId(callable $get): ?int
    {
        $scope = $get('officeScope') ?? HrmsOfficeScope::HEAD_OFFICE;

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($get('orgRegionalOfficeId'))
                ? (int) $get('orgRegionalOfficeId')
                : null,
            HrmsOfficeScope::SUB_OFFICE => filled($get('orgSubOfficeId'))
                ? (int) $get('orgSubOfficeId')
                : null,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    public static function wingDisabled(callable $get): bool
    {
        $scope = $get('officeScope') ?? HrmsOfficeScope::HEAD_OFFICE;

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => ! $get('orgRegionalOfficeId'),
            HrmsOfficeScope::SUB_OFFICE => ! $get('orgSubOfficeId'),
            default => false,
        };
    }
}
