<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\Schemas\HrmsOrgUnitForm;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOrganogram;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class EditHrmsOrgUnit extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsOrgUnitResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public function form(Schema $schema): Schema
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

        return HrmsOrgUnitForm::configure($schema, $record->level);
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm';

        return [
            HrmsDeleteAction::make()
                ->label('Remove')
                ->modalHeading('Remove unit')
                ->modalDescription('This marks the unit as inactive. Units with active children cannot be removed.')
                ->modalSubmitActionLabel('Remove')
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsOrgUnitResource::deleteSuccessNotification($action->getRecord())
                )
                ->visible(fn (): bool => HrmsOrgUnitResource::canDelete($this->getRecord()))
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

        $data['name'] = $this->data['name'] ?? $data['name'] ?? '';

        if (! HrmsOrganogram::isCanonicalWing($record)) {
            $data['code'] = $this->data['code'] ?? $data['code'] ?? '';
        }

        if ($record->level !== HrmsOrganogram::LEVEL_WING && HrmsOrganogram::parentLevelFor($record->level)) {
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : $record->parentId;
        }

        $data['status'] = $record->status ?? 'active';

        return $data;
    }

    protected function beforeValidate(): void
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

        $rules = [
            'data.name' => ['required', 'string', 'max:150'],
        ];

        if (! HrmsOrganogram::isCanonicalWing($record)) {
            $rules['data.code'] = [
                'required',
                'string',
                'max:40',
                Rule::unique('hrms_org_units', 'code')
                    ->where('level', $record->level)
                    ->ignore($record->id),
            ];
        }

        if (HrmsOrganogram::parentLevelFor($record->level) && $record->level !== HrmsOrganogram::LEVEL_WING) {
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
        }

        $this->validate($rules);
    }

    protected function getRedirectUrl(): ?string
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

        return HrmsOrgUnitResource::listUrlForLevel($record->level);
    }

    protected function getSavedNotification(): ?Notification
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();
        $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$record->level] ?? 'Unit';

        return Notification::make()
            ->success()
            ->title(__($label.' updated successfully.'))
            ->seconds(6);
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.orgunits.partials.org-unit-edit-form-footer')
            ->extraAttributes(['class' => 'fi-hrms-org-unit-form-footer w-full']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();
        $levelLabel = HrmsOrganogram::LEVEL_LABELS[$record->level] ?? 'Organogram';
        $singular = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$record->level] ?? 'Unit';
        $listUrl = HrmsOrgUnitResource::listUrlForLevel($record->level);
        $recordTitle = (string) ($record->name ?? $record->getKey());

        return [
            'sectionLabel' => $levelLabel,
            'pageLabel' => 'Edit: '.$recordTitle,
            'listUrl' => $listUrl,
            'boxTitle' => 'Edit '.$singular,
            'backLabel' => 'Back to '.$levelLabel,
        ];
    }
}
