<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Schemas;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeScopedOrgTierForm;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScopeOrgForm;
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

        $usesTierCascade = fn (callable $get): bool => filled($get('roleLevelCode'))
            && ($usesLegacyOrg($get) || HrmsEmployeeScopedOrgTierForm::usesScopedTierPlacement($get));

        $usesScopedHqPost = fn (callable $get): bool => HrmsEmployeeScopedOrgTierForm::usesScopedTierPlacement($get);

        return [
            Select::make('orgHeadId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD])
                ->options(fn (): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_HEAD,
                    null,
                ))
                ->default($headDefault)
                ->searchable()
                ->placeholder('Select Head')
                ->disabled()
                ->dehydrated()
                ->visible(fn (callable $get): bool => $usesLegacyOrg($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_HEAD,
                    )),

            Select::make('orgWingId')
                ->label(fn (callable $get): string => $usesScopedHqPost($get)
                    ? ($get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL
                        ? 'Director General (designation)'
                        : 'Director General (wing)')
                    : HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_WING,
                    HrmsOfficeScopeOrgForm::wingParentId($get),
                    $get('roleLevelCode'),
                    $get('officeScope'),
                ))
                ->searchable()
                ->placeholder(fn (callable $get): string => 'Select '.($usesScopedHqPost($get)
                    ? ($get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL
                        ? 'Director General (designation)'
                        : 'Director General (wing)')
                    : HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]))
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesTierCascade($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_WING,
                    ))
                ->required(fn (callable $get): bool => $usesTierCascade($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_WING,
                    ))
                ->disabled(fn (callable $get): bool => HrmsOfficeScopeOrgForm::wingDisabled($get))
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_WING);
                }),

            Select::make('orgSectionId')
                ->label(fn (callable $get): string => $usesScopedHqPost($get)
                    ? ($get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DIRECTOR
                        ? 'Director (designation)'
                        : 'Director (section)')
                    : HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SECTION,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SECTION) ?? (filled($get('orgWingId')) ? (int) $get('orgWingId') : null),
                    $get('roleLevelCode'),
                    $get('officeScope'),
                ))
                ->searchable()
                ->placeholder(fn (callable $get): string => 'Select '.($usesScopedHqPost($get)
                    ? ($get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DIRECTOR
                        ? 'Director (designation)'
                        : 'Director (section)')
                    : HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]))
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesTierCascade($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SECTION,
                    )
                    && (! $usesScopedHqPost($get)
                        || ($get('roleLevelCode') !== HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL
                            && filled($get('orgWingId')))))
                ->required(fn (callable $get): bool => $usesTierCascade($get)
                    && HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                        $get('roleLevelCode'),
                        HrmsOrganogram::LEVEL_SECTION,
                    ))
                ->disabled(fn (callable $get): bool => ! $get('orgWingId'))
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SECTION);
                }),

            Select::make('orgSubSection1Id')
                ->label(fn (callable $get): string => $usesScopedHqPost($get)
                    ? ($get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                        ? 'Designation'
                        : 'Deputy Director')
                    : HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SUB_SECTION_1,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SUB_SECTION_1) ?? (filled($get('orgSectionId')) ? (int) $get('orgSectionId') : null),
                    $get('roleLevelCode'),
                    $get('officeScope'),
                ))
                ->searchable()
                ->placeholder(fn (callable $get): string => 'Select '.($usesScopedHqPost($get)
                    ? ($get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                        ? 'designation'
                        : 'Deputy Director')
                    : HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]))
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesTierCascade($get)
                    && (
                        $usesLegacyOrg($get)
                            ? HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                            )
                            : (
                                $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                                || NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))
                            ) && filled($get('orgSectionId'))
                    ))
                ->required(fn (callable $get): bool => $usesTierCascade($get)
                    && (
                        $usesLegacyOrg($get)
                            ? HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                            )
                            : $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                            || NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))
                    ))
                ->disabled(fn (callable $get): bool => ! $get('orgSectionId'))
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SUB_SECTION_1);
                }),

            Select::make('orgSubSection2Id')
                ->label(fn (callable $get): string => $usesScopedHqPost($get)
                    ? 'Designation'
                    : HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SUB_SECTION_2) ?? (filled($get('orgSubSection1Id')) ? (int) $get('orgSubSection1Id') : null),
                    $get('roleLevelCode'),
                    $get('officeScope'),
                ))
                ->searchable()
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => $usesTierCascade($get)
                    && (
                        $usesLegacyOrg($get)
                            ? HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                            )
                            : NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))
                            && filled($get('orgSubSection1Id'))
                    ))
                ->required(fn (callable $get): bool => $usesTierCascade($get)
                    && (
                        $usesLegacyOrg($get)
                            ? HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                            )
                            : NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))
                            && HrmsEmployeeScopedOrgTierForm::scopedDdHasAdPosts($get)
                    ))
                ->disabled(fn (callable $get): bool => $usesScopedHqPost($get)
                    ? filled($get('orgSubSection1Id')) && ! HrmsEmployeeScopedOrgTierForm::scopedDdHasAdPosts($get)
                    : ! $get('orgSubSection1Id'))
                ->placeholder(fn (callable $get): string => $usesScopedHqPost($get)
                    && filled($get('orgSubSection1Id'))
                    && ! HrmsEmployeeScopedOrgTierForm::scopedDdHasAdPosts($get)
                    ? 'No AD posts under this DD'
                    : 'Select designation'),
        ];
    }
}
