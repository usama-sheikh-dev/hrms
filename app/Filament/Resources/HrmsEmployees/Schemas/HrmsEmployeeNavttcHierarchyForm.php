<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Schemas;

use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOfficeScopeOrgForm;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgAssistantDirector;
use App\Support\HrmsSeatCapacityService;
use App\Support\HrmsOrganogram;
use App\Support\NavttcHqHierarchy;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;

final class HrmsEmployeeNavttcHierarchyForm
{
    /**
     * @return array<int, \Filament\Forms\Components\Component|\Filament\Schemas\Components\Component>
     */
    public static function schema(): array
    {
        $usesHeadOfficeNavttc = fn (callable $get): bool => NavttcHqHierarchy::isHqPostRole($get('roleLevelCode'))
            && HrmsOfficeScope::isHeadOfficeLike($get('officeScope') ?? HrmsOfficeScope::HEAD_OFFICE);

        return [
            ...HrmsOfficeScopeOrgForm::employeeCascadeFields(),

            Select::make('roleLevelCode')
                ->label('NAVTTC role')
                ->options(fn (): array => HrmsNavttcRoleLevels::employeeFormSelectOptions(includeOrderPrefix: false, includeBps: false))
                ->searchable()
                ->required()
                ->live()
                ->placeholder('Select role')
                ->afterStateUpdated(function (callable $set, callable $get, $state, $livewire): void {
                    self::resetHierarchy($set);

                    if (! NavttcHqHierarchy::isHqPostRole(is_string($state) ? $state : null)) {
                        $placement = HrmsEmployeeRoleOrgPlacement::resetPlacementForRoleChange(
                            [
                                'orgHeadId' => HrmsOrganogram::headUnitId(),
                                'orgRegionalOfficeId' => $get('orgRegionalOfficeId'),
                                'orgSubOfficeId' => $get('orgSubOfficeId'),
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

                        $set('designationPick', null);
                    }

                    HrmsEmployeeForm::syncReportingManager($set, $get, $livewire);
                }),

            Hidden::make('orgHeadId')
                ->default(fn (): ?int => HrmsOrganogram::headUnitId())
                ->dehydrated(),

            Select::make('navttcWing')
                ->label(fn (callable $get): string => $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL
                    ? 'Director General (designation)'
                    : 'Director General (wing)')
                ->options(fn (): array => NavttcHqHierarchy::wingOptions())
                ->searchable()
                ->required()
                ->live()
                ->placeholder('Select wing')
                ->visible($usesHeadOfficeNavttc)
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    $set('navttcDirector', null);
                    $set('navttcDd', null);
                    $set('navttcAdPost', null);
                    HrmsEmployeeForm::syncReportingManager($set, $get, $livewire);
                }),

            Select::make('navttcDirector')
                ->label(fn (callable $get): string => $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DIRECTOR
                    ? 'Director (designation)'
                    : 'Director (section)')
                ->options(fn (callable $get): array => NavttcHqHierarchy::directorOptions($get('navttcWing')))
                ->searchable()
                ->required()
                ->live()
                ->placeholder('Select director')
                ->visible(fn (callable $get): bool => $usesHeadOfficeNavttc($get)
                    && $get('roleLevelCode') !== HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL
                    && filled($get('navttcWing')))
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    $set('navttcDd', null);
                    $set('navttcAdPost', null);
                    HrmsEmployeeForm::syncReportingManager($set, $get, $livewire);
                }),

            Select::make('navttcDd')
                ->label(fn (callable $get): string => $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                    ? 'Designation'
                    : 'Deputy Director')
                ->options(fn (callable $get): array => NavttcHqHierarchy::ddOptions(
                    $get('navttcWing'),
                    $get('navttcDirector'),
                ))
                ->searchable()
                ->required()
                ->live()
                ->placeholder(fn (callable $get): string => $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                    ? 'Select designation'
                    : 'Select DD post')
                ->visible(fn (callable $get): bool => $usesHeadOfficeNavttc($get)
                    && (
                        $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                        || NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))
                    )
                    && filled($get('navttcDirector')))
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    $set('navttcAdPost', null);
                    HrmsEmployeeForm::syncReportingManager($set, $get, $livewire);
                }),

            Select::make('navttcAdPost')
                ->label('Designation')
                ->options(fn (callable $get): array => self::adOptionsWithCapacity(
                    $get('navttcWing'),
                    $get('navttcDirector'),
                    $get('navttcDd'),
                ))
                ->disableOptionWhen(fn (string $value, callable $get): bool => self::isAdPostFull(
                    $value,
                    $get('navttcDd'),
                    $get('navttcDirector'),
                    $get('navttcWing'),
                ))
                ->searchable()
                ->required(fn (callable $get): bool => NavttcHqHierarchy::ddHasAdPosts(
                    $get('navttcWing'),
                    $get('navttcDirector'),
                    $get('navttcDd'),
                ))
                ->disabled(fn (callable $get): bool => filled($get('navttcDd'))
                    && ! NavttcHqHierarchy::ddHasAdPosts(
                        $get('navttcWing'),
                        $get('navttcDirector'),
                        $get('navttcDd'),
                    ))
                ->placeholder(fn (callable $get): string => filled($get('navttcDd'))
                    && ! NavttcHqHierarchy::ddHasAdPosts(
                        $get('navttcWing'),
                        $get('navttcDirector'),
                        $get('navttcDd'),
                    )
                    ? 'No AD posts under this DD'
                    : 'Select designation')
                ->live()
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    HrmsEmployeeForm::syncReportingManager($set, $get, $livewire);
                })
                ->visible(fn (callable $get): bool => $usesHeadOfficeNavttc($get)
                    && NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))
                    && filled($get('navttcDd'))),
        ];
    }

    /**
     * @param  callable(string, mixed): void  $set
     */
    private static function resetHierarchy(callable $set): void
    {
        HrmsEmployeeOrgPlacement::clearHierarchySelections($set);
        $set('orgWingId', null);
        $set('orgSectionId', null);
        $set('orgSubSection1Id', null);
        $set('orgSubSection2Id', null);
    }

    /**
     * Returns AD options enriched with seat availability labels.
     * Full posts are suffixed with " (Full)", others with " (N available)".
     *
     * @return array<string, string>
     */
    private static function adOptionsWithCapacity(?string $wing, ?string $director, ?string $dd): array
    {
        $baseOptions = NavttcHqHierarchy::adOptions($wing, $director, $dd);

        if (empty($baseOptions) || ! filled($dd)) {
            return $baseOptions;
        }

        $ddModel = HrmsOrgDeputyDirector::query()
            ->where('name', $dd)
            ->when(filled($director), function ($q) use ($director, $wing) {
                $q->whereHas('section', function ($sq) use ($director, $wing) {
                    $sq->where('name', $director);
                    if (filled($wing)) {
                        $sq->whereHas('wing', fn ($wq) => $wq->where('name', $wing));
                    }
                });
            })
            ->first();

        if (! $ddModel) {
            return $baseOptions;
        }

        $enriched = [];
        foreach ($baseOptions as $key => $label) {
            $adModel = HrmsOrgAssistantDirector::query()
                ->where('name', $key)
                ->where('section1Id', $ddModel->id)
                ->first();

            if ($adModel) {
                $label .= HrmsSeatCapacityService::optionSuffix(HrmsOrganogram::LEVEL_SUB_SECTION_2, (int) $adModel->id);
            }

            $enriched[$key] = $label;
        }

        return $enriched;
    }

    /**
     * Returns true when the given AD post name is at full capacity.
     */
    private static function isAdPostFull(string $adPostName, ?string $dd, ?string $director, ?string $wing): bool
    {
        if (! filled($dd)) {
            return false;
        }

        $ddModel = HrmsOrgDeputyDirector::query()
            ->where('name', $dd)
            ->when(filled($director), function ($q) use ($director, $wing) {
                $q->whereHas('section', function ($sq) use ($director, $wing) {
                    $sq->where('name', $director);
                    if (filled($wing)) {
                        $sq->whereHas('wing', fn ($wq) => $wq->where('name', $wing));
                    }
                });
            })
            ->first();

        if (! $ddModel) {
            return false;
        }

        $adModel = HrmsOrgAssistantDirector::query()
            ->where('name', $adPostName)
            ->where('section1Id', $ddModel->id)
            ->first();

        if (! $adModel) {
            return false;
        }

        return HrmsSeatCapacityService::isAtCapacity(HrmsOrganogram::LEVEL_SUB_SECTION_2, (int) $adModel->id);
    }
}
