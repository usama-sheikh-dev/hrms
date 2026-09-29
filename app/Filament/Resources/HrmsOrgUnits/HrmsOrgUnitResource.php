<?php



namespace App\Filament\Resources\HrmsOrgUnits;



use App\Filament\Resources\HrmsOrgUnits\Pages\CreateHrmsOrgUnit;

use App\Filament\Resources\HrmsOrgUnits\Pages\EditHrmsOrgUnit;

use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\ViewHrmsOrgUnit;

use App\Filament\Resources\HrmsOrgUnits\Tables\HrmsOrgUnitsTable;

use App\Models\HrmsOrgUnit;

use App\Support\Hrms;

use App\Support\HrmsOrganogram;

use BackedEnum;

use Filament\Notifications\Notification;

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

    protected static ?string $model = HrmsOrgUnit::class;



    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;



    protected static ?string $navigationLabel = 'HQ Organogram';



    protected static ?string $modelLabel = 'Organogram unit';



    protected static ?string $pluralModelLabel = 'Organogram units';



    protected static bool $shouldRegisterNavigation = false;



    abstract public static function organogramLevel(): string;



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

        if ($record instanceof HrmsOrgUnit && HrmsOrganogram::isSeedOnlyListLevel($record->level)) {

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



        if (! $record instanceof HrmsOrgUnit) {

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



        if (! $record instanceof HrmsOrgUnit) {

            return false;

        }



        return HrmsOrganogram::canActivateUnit($record);

    }



    public static function canDeleteAny(): bool

    {

        $user = auth()->user();



        return Hrms::can($user, 'HRMS_ORG_UNITS', 'delete');

    }



    public static function deleteSuccessNotification(Model|array|null $record): Notification

    {

        $name = $record instanceof HrmsOrgUnit ? $record->name : ($record['name'] ?? null);



        return Notification::make()

            ->success()

            ->title('Unit removed')

            ->body(filled($name) ? $name.' has been marked inactive.' : 'Organogram unit has been marked inactive.');

    }

}

