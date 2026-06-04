<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Schemas;

use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrmsDesignationForm
{
    public static function configure(Schema $schema): Schema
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

        return $schema
            ->components([
                Section::make('Designation details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Designation name')
                            ->placeholder('e.g. Assistant Director')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('level')
                            ->label('Level / BPS')
                            ->placeholder('Optional — auto-filled from role')
                            ->maxLength(50),
                    ])
                    ->columns(2),
                Section::make('NAVTTC role & organogram mapping')
                    ->description('Select the role, then map Wing → Section → DD (and deeper levels when required). Example: AD requires Wing, Director (section), and Section 1 (DD).')
                    ->schema([
                        Select::make('roleLevelCode')
                            ->label('NAVTTC role')
                            ->options(fn (): array => HrmsNavttcRoleLevels::selectOptions())
                            ->native(true)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (callable $set, callable $get, $state): void {
                                $placement = HrmsEmployeeRoleOrgPlacement::resetPlacementForRoleChange(
                                    [
                                        'orgHeadId' => HrmsOrganogram::headUnitId(),
                                        'orgWingId' => $get('orgWingId'),
                                        'orgSectionId' => $get('orgSectionId'),
                                        'orgSubSection1Id' => $get('orgSubSection1Id'),
                                        'orgSubSection2Id' => $get('orgSubSection2Id'),
                                    ],
                                    is_string($state) ? $state : null,
                                );
                                foreach ($placement as $field => $value) {
                                    $set($field, $value);
                                }
                                $role = HrmsNavttcRoleLevels::get(is_string($state) ? $state : null);
                                if ($role) {
                                    $set('level', 'BPS '.$role['bps']);
                                }
                            })
                            ->helperText(fn (callable $get): ?string => HrmsEmployeeRoleOrgPlacement::formHint($get('roleLevelCode'))),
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
                            ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_HEAD,
                            ))
                            ->helperText('Head office root node.'),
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
                            ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_WING,
                            ))
                            ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_WING,
                            ))
                            ->afterStateUpdated(function (callable $set): void {
                                HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_WING);
                            }),
                        Select::make('orgSectionId')
                            ->label('Director (section)')
                            ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                                HrmsOrganogram::LEVEL_SECTION,
                                $parentIdFor($get, HrmsOrganogram::LEVEL_SECTION),
                                $get('roleLevelCode'),
                            ))
                            ->native(true)
                            ->nullable()
                            ->live()
                            ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SECTION,
                            ))
                            ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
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
                            ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                            ))
                            ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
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
                            ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                            ))
                            ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                                $get('roleLevelCode'),
                                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                            ))
                            ->disabled(fn (callable $get): bool => ! $get('orgSubSection1Id')),
                    ])
                    ->columns(1),
            ]);
    }
}
