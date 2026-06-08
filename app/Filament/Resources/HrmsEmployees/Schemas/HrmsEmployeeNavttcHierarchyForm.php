<?php



declare(strict_types=1);



namespace App\Filament\Resources\HrmsEmployees\Schemas;



use App\Support\HrmsEmployeeRoleOrgPlacement;

use App\Support\HrmsNavttcRoleLevels;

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

        return [

            Select::make('roleLevelCode')

                ->label('NAVTTC role')

                ->options(fn (): array => HrmsNavttcRoleLevels::employeeFormSelectOptions(includeOrderPrefix: false, includeBps: false))

                ->native(true)

                ->required()

                ->live()

                ->placeholder('Select role')

                ->afterStateUpdated(function (callable $set, callable $get, $state, $livewire): void {

                    self::resetHierarchy($set);



                    if (! NavttcHqHierarchy::isHqPostRole(is_string($state) ? $state : null)) {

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

                ->native(true)

                ->required()

                ->live()

                ->placeholder('Select wing')

                ->visible(fn (callable $get): bool => NavttcHqHierarchy::isHqPostRole($get('roleLevelCode')))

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

                ->native(true)

                ->required()

                ->live()

                ->placeholder('Select director')

                ->visible(fn (callable $get): bool => NavttcHqHierarchy::isHqPostRole($get('roleLevelCode'))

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

                ->native(true)

                ->required()

                ->live()

                ->placeholder(fn (callable $get): string => $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR

                    ? 'Select designation'

                    : 'Select DD post')

                ->visible(fn (callable $get): bool => (
                    $get('roleLevelCode') === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
                    || NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))
                ) && filled($get('navttcDirector')))

                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {

                    $set('navttcAdPost', null);

                    HrmsEmployeeForm::syncReportingManager($set, $get, $livewire);

                }),



            Select::make('navttcAdPost')

                ->label('Designation')

                ->options(fn (callable $get): array => NavttcHqHierarchy::adOptions(

                    $get('navttcWing'),

                    $get('navttcDirector'),

                    $get('navttcDd'),

                ))

                ->native(true)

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

                ->visible(fn (callable $get): bool => NavttcHqHierarchy::isAdPostRole($get('roleLevelCode'))

                    && filled($get('navttcDd'))),

        ];

    }



    private static function resetHierarchy(callable $set): void

    {

        $set('navttcWing', null);

        $set('navttcDirector', null);

        $set('navttcDd', null);

        $set('navttcAdPost', null);

        $set('orgWingId', null);

        $set('orgSectionId', null);

        $set('orgSubSection1Id', null);

        $set('orgSubSection2Id', null);

        $set('designationPick', null);

        $set('managerId', null);

        $set('reportingManagerLabel', null);

        $set('reportingManager', null);

    }

}


