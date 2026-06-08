<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Schemas;

use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsOrganogram;
use App\Support\NavttcHqHierarchy;
use Filament\Forms\Components\Select;

final class HrmsDesignationLegacyOrgForm
{
    /**
     * @return array<int, \Filament\Forms\Components\Component>
     */
    public static function schema(): array
    {
        $headDefault = fn (): ?int => HrmsOrganogram::headUnitId();

        $parentIdFor = function (callable $get, string $level): ?int {
            $parentLevel = HrmsOrganogram::parentLevelFor($level);
            if (! $parentLevel) {
                return null;
            }
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel];
            $value = $get($parentField);

            return filled($value) ? (int) $value : null;
        };

        $usesLegacyOrg = fn (callable $get): bool => filled($get('roleLevelCode'))
            && ! NavttcHqHierarchy::isHqPostRole($get('roleLevelCode'));

        return [
            Select::make('orgHeadId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD])
                ->options(fn (): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_HEAD,
                    null,
                ))
                ->default($headDefault)
                ->native(true)
                ->disabled()
                ->dehydrated()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_HEAD,
                    )),

            Select::make('orgWingId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_WING,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_WING) ?? $headDefault(),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_WING,
                    ))
                ->required(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_WING,
                    ))
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_WING);
                }),

            Select::make('orgSectionId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SECTION,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SECTION),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SECTION,
                    ))
                ->required(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SECTION,
                    ))
                ->disabled(fn (callable $get): bool => ! $get('orgWingId'))
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SECTION);
                }),

            Select::make('orgSubSection1Id')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SUB_SECTION_1,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SUB_SECTION_1),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SUB_SECTION_1,
                    ))
                ->required(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SUB_SECTION_1,
                    ))
                ->disabled(fn (callable $get): bool => ! $get('orgSectionId'))
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SUB_SECTION_1);
                }),

            Select::make('orgSubSection2Id')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SUB_SECTION_2),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    ))
                ->required(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    ))
                ->disabled(fn (callable $get): bool => ! $get('orgSubSection1Id')),
        ];
    }
}
