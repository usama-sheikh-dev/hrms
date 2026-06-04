<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class ViewHrmsEmployee extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.view-hrms-employee';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->load([
            'department',
            'designation',
            'employeeType',
            'orgHead',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
            'manager',
            'documents',
            'domicileProvince',
            'hrQualification',
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDisableAction::make()
                ->visible(fn (): bool => static::getResource()::canDelete($this->getRecord()))
                ->successNotification(
                    fn (\Filament\Actions\DeleteAction $action): \Filament\Notifications\Notification => HrmsEmployeeResource::disableSuccessNotification($action->getRecord())
                )
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var \App\Models\HrmsEmployee $employee */
        $employee = $this->record;
        $resource = static::getResource();
        $recordTitle = $employee->full_name;

        return [
            'employee' => $employee,
            'breadcrumbLabel' => $recordTitle,
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Employees',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($employee)
                ? $resource::getUrl('edit', ['record' => $employee])
                : null,
            'roleLabel' => filled($employee->roleLevelCode)
                ? HrmsNavttcRoleLevels::label($employee->roleLevelCode)
                : '—',
            'placementSteps' => self::placementStepsFor($employee),
        ];
    }

    /**
     * @return list<array{label: string, name: string}>
     */
    private static function placementStepsFor(\App\Models\HrmsEmployee $employee): array
    {
        $steps = [];
        $levels = [
            HrmsOrganogram::LEVEL_HEAD => $employee->orgHead,
            HrmsOrganogram::LEVEL_WING => $employee->orgWing,
            HrmsOrganogram::LEVEL_SECTION => $employee->orgSection,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $employee->orgSubSection1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $employee->orgSubSection2,
        ];

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            $unit = $levels[$level] ?? null;
            if (! $unit) {
                continue;
            }

            $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? ucfirst($level);
            if ($level === HrmsOrganogram::LEVEL_SECTION) {
                $label = __('Director (section)');
            }

            $name = $unit->name;
            if (filled($unit->code)) {
                $name .= ' · '.$unit->code;
            }

            $steps[] = [
                'label' => $label,
                'name' => $name,
            ];
        }

        return $steps;
    }
}
