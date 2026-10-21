<?php



namespace App\Filament\Resources\HrmsOrgUnits;



use App\Filament\Resources\HrmsOrgUnits\Pages\CreateHrmsOrgUnit;

use App\Filament\Resources\HrmsOrgUnits\Pages\EditHrmsOrgUnit;

use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\ViewHrmsOrgUnit;

use App\Filament\Resources\HrmsOrgUnits\Tables\HrmsOrgUnitsTable;

use App\Support\Hrms;

use App\Support\HrmsOrganogram;

use App\Support\HrmsPageAlert;

use BackedEnum;

use Filament\Panel;

use Filament\Resources\Pages\PageRegistration;

use Filament\Resources\Resource;

use Filament\Schemas\Schema;

use Filament\Support\Icons\Heroicon;

use Filament\Tables\Table;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Support\Facades\Route as RouteFacade;



abstract class HrmsOrgUnitResource extends Resource

{


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;



    protected static ?string $navigationLabel = 'HQ Organogram';



    protected static ?string $modelLabel = 'Organogram unit';



    protected static ?string $pluralModelLabel = 'Organogram units';



    protected static bool $shouldRegisterNavigation = false;



    abstract public static function organogramLevel(): string;

    /**
     * Tier model for this level (HrmsOrgHead, HrmsOrgWing, …).
     *
     * @return class-string<Model>
     */
    public static function getModel(): string
    {
        $class = HrmsOrganogram::modelClassForLevel(static::organogramLevel());

        if ($class === null) {
            throw new \LogicException('No tier model is registered for organogram level ['.static::organogramLevel().'].');
        }

        return $class;
    }



    public static function getSlug(?Panel $panel = null): string

    {

        return HrmsOrganogram::urlSlugForLevel(static::organogramLevel());

    }



    public static function form(Schema $schema): Schema

    {

        return $schema;

    }



    public static function table(Table $table): Table

    {

        return HrmsOrgUnitsTable::configure($table, static::organogramLevel());

    }



    public static function getRelations(): array

    {

        return [];

    }



    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrgUnits::route('/'),
            'create' => CreateHrmsOrgUnit::route('/create'),
            'view' => static::orgUnitViewRoute(),
            'edit' => static::orgUnitEditRoute(),
        ];
    }

    protected static function orgUnitViewRoute(): PageRegistration
    {
        return static::orgUnitRecordRoute(ViewHrmsOrgUnit::class, '/{record}');
    }

    protected static function orgUnitEditRoute(): PageRegistration
    {
        return static::orgUnitRecordRoute(EditHrmsOrgUnit::class, '/{record}/edit');
    }

    /**
     * @param  class-string<\Filament\Resources\Pages\Page>  $pageClass
     */
    protected static function orgUnitRecordRoute(string $pageClass, string $path): PageRegistration
    {
        return new PageRegistration(
            page: $pageClass,
            route: fn (Panel $panel): \Illuminate\Routing\Route => RouteFacade::get($path, $pageClass)
                ->where('record', HrmsOrganogram::RECORD_ROUTE_PATTERN)
                ->middleware($pageClass::getRouteMiddleware($panel))
                ->withoutMiddleware($pageClass::getWithoutRouteMiddleware($panel)),
        );
    }



    public static function listUrlForLevel(string $level, array $parents = []): string

    {

        return HrmsOrganogram::listUrlForLevel($level, $parents);

    }



    public static function canViewAny(): bool

    {

        $user = auth()->user();



        return Hrms::can($user, 'HRMS_ORG_UNITS', 'read');

    }



    public static function canCreate(): bool

    {

        $user = auth()->user();



        return Hrms::can($user, 'HRMS_ORG_UNITS', 'create');

    }



    public static function canEdit($record): bool

    {

        $user = auth()->user();

        if ($record instanceof Model && HrmsOrganogram::isSeedOnlyListLevel((string) HrmsOrganogram::levelForRecord($record))) {

            return false;

        }



        return Hrms::can($user, 'HRMS_ORG_UNITS', 'update');

    }



    public static function canDelete($record): bool

    {

        $user = auth()->user();

        if (! Hrms::can($user, 'HRMS_ORG_UNITS', 'delete')) {

            return false;

        }



        if (! $record instanceof Model || HrmsOrganogram::levelForRecord($record) === null) {

            return false;

        }



        return HrmsOrganogram::canDeleteUnit($record);

    }



    public static function canEnable($record): bool

    {

        $user = auth()->user();

        if (! Hrms::can($user, 'HRMS_ORG_UNITS', 'update')) {

            return false;

        }



        if (! $record instanceof Model || HrmsOrganogram::levelForRecord($record) === null) {

            return false;

        }



        return HrmsOrganogram::canActivateUnit($record);

    }



    public static function canDeleteAny(): bool

    {

        $user = auth()->user();



        return Hrms::can($user, 'HRMS_ORG_UNITS', 'delete');

    }



    public static function flashDeleteSuccess(Model|array|null $record): void

    {

        $name = $record instanceof Model ? $record->name : ($record['name'] ?? null);

        HrmsPageAlert::success(filled($name) ? $name.' has been marked inactive.' : 'Organogram unit has been marked inactive.');

    }

}

