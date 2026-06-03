<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrgUnitLevelResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Filament\Resources\HrmsOrgUnits\Schemas\HrmsOrgUnitForm;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOrganogram;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;
class CreateHrmsOrgUnit extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;
    use ResolvesHrmsOrgUnitLevelResource;

    protected static string $resource = HrmsOrgWingResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public string $orgLevel = HrmsOrganogram::LEVEL_WING;

    public function mount(): void
    {
        /** @var class-string<HrmsOrgUnitResource> $resourceClass */
        $resourceClass = static::getResource();
        $this->orgLevel = $resourceClass::organogramLevel();

        if (HrmsOrganogram::isNestedLevel($this->orgLevel)) {
            HrmsOrganogram::assertNestedParentScope($this->orgLevel);
        }

        if (! HrmsOrganogram::canCreateAtLevel($this->orgLevel)) {
            $this->redirect(HrmsOrgUnitResource::listUrlForLevel(
                $this->orgLevel,
                HrmsOrganogram::routeParametersFromRequest()
            ));

            return;
        }

        parent::mount();

        if ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $this->data['parentId'] = (int) request()->route('section');
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $this->data['parentId'] = (int) request()->route('sub_section');
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_WING) {
            $this->redirectIfMissingHead();
        }

        $this->data['code'] = $this->data['code'] ?? '';
        $this->data['parentId'] = $this->data['parentId'] ?? null;
    }

    public function form(Schema $schema): Schema
    {
        return HrmsOrgUnitForm::configure($schema, $this->orgLevel);
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    public function updatedDataName(?string $value): void
    {
        if (! filled($value) || blank($this->data['code'] ?? null)) {
            return;
        }

        $prefix = match ($this->orgLevel) {
            HrmsOrganogram::LEVEL_WING => 'WING',
            HrmsOrganogram::LEVEL_SECTION => 'SEC',
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'SS1',
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => 'SS2',
            default => 'ORG',
        };

        $this->data['code'] = HrmsOrganogram::suggestCodeFromName($value, $prefix);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['level'] = $this->orgLevel;
        $data['status'] = 'active';
        $data['isFixed'] = false;
        $data['name'] = $this->data['name'] ?? $data['name'] ?? '';
        $data['code'] = $this->data['code'] ?? $data['code'] ?? '';
        $data['legacyDepartmentId'] = null;

        if ($this->orgLevel === HrmsOrganogram::LEVEL_WING) {
            $data['parentId'] = HrmsOrganogram::headUnit()?->id;
            $data['externalId'] = HrmsOrganogram::uniqueWingExternalId((string) $data['code']);
        } else {
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : null;
            $data['externalId'] = HrmsOrganogram::uniqueExternalIdForLevel($this->orgLevel, (string) $data['code']);
        }

        $data['sortOrder'] = (int) (HrmsOrgUnit::query()
            ->where('level', $this->orgLevel)
            ->max('sortOrder') ?? 0) + 1;

        return $data;
    }

    protected function beforeValidate(): void
    {
        $rules = [
            'data.name' => ['required', 'string', 'max:150'],
            'data.code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('hrms_org_units', 'code')->where('level', $this->orgLevel),
            ],
        ];

        if (HrmsOrganogram::parentLevelFor($this->orgLevel)) {
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
        }

        $this->validate($rules);
    }

    protected function getRedirectUrl(): string
    {
        return HrmsOrgUnitResource::listUrlForLevel(
            $this->orgLevel,
            HrmsOrganogram::routeParametersFromRequest()
        );
    }

    protected function getCreatedNotification(): ?Notification
    {
        $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$this->orgLevel] ?? 'Unit';

        return Notification::make()
            ->success()
            ->title(__($label.' created successfully.'))
            ->seconds(6);
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.orgunits.partials.org-unit-create-form-footer')
            ->extraAttributes(['class' => 'fi-hrms-org-unit-form-footer w-full']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $levelLabel = HrmsOrganogram::LEVEL_LABELS[$this->orgLevel] ?? 'Organogram';
        $singular = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$this->orgLevel] ?? 'Unit';
        $listUrl = HrmsOrgUnitResource::listUrlForLevel(
            $this->orgLevel,
            HrmsOrganogram::routeParametersFromRequest()
        );

        return [
            'sectionLabel' => $levelLabel,
            'pageLabel' => 'Create '.$singular,
            'listUrl' => $listUrl,
            'boxTitle' => 'Create '.$singular,
            'backLabel' => 'Back to '.$levelLabel,
        ];
    }

    private function redirectIfMissingHead(): void
    {
        if (HrmsOrganogram::headUnit()) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('HQ head not found')
            ->body('Seed the organogram before adding wings.')
            ->send();

        $this->redirect(HrmsOrgUnitResource::listUrlForLevel(HrmsOrganogram::LEVEL_HEAD));
    }
}
