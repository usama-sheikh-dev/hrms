<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsEmployeeViewData;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class ViewHrmsEmployee extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.view-hrms-employee';

    /**
     * Accordion sections whose bodies have been lazy-loaded.
     *
     * @var array<string, bool>
     */
    public array $readyViewSections = [];

    /**
     * Deep-linked View accordion step-key (from ?module= / ?section=).
     */
    public ?string $focusedViewSection = null;

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        // Header + counts only — heavy section collections load on accordion open.
        $this->record->load(HrmsEmployeeViewData::headerRelations());
        HrmsEmployeeViewData::applyHeaderCounts($this->record);

        $rawModule = request()->query('module') ?? request()->query('section');
        $viewSection = HrmsEmployeeModuleCatalog::viewSectionKey(trim((string) $rawModule));
        // Also allow direct View step keys (personal, hierarchy, training, …).
        if ($viewSection === null && filled($rawModule)) {
            $candidate = trim((string) $rawModule);
            if (HrmsEmployeeViewData::sectionRelations($candidate) !== [] || in_array($candidate, [
                'personal', 'family_tree', 'employment', 'hierarchy', 'training',
            ], true)) {
                $viewSection = $candidate;
            }
        }

        if ($viewSection !== null) {
            $this->focusedViewSection = $viewSection;
            // Family Tree lives inside Personal information — hydrate/open the parent panel.
            $openPanelKey = $viewSection === 'family_tree' ? 'personal' : $viewSection;
            $this->ensureViewSectionReady($openPanelKey);
            if ($viewSection === 'family_tree') {
                $this->ensureViewSectionReady('family_tree');
            }
            $this->js(
                'window.dispatchEvent(new CustomEvent("hrms-employee-panels-open", { detail: { key: '
                .json_encode($openPanelKey)
                .' } }))'
            );
        }
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    /**
     * Lazy-load one accordion body when first opened (Alpine already expands the panel).
     */
    public function ensureViewSectionReady(string $sectionKey): void
    {
        $sectionKey = trim($sectionKey);
        if ($sectionKey === '') {
            return;
        }

        if (($this->readyViewSections[$sectionKey] ?? false) === true) {
            if (method_exists($this, 'skipRender')) {
                $this->skipRender();
            }

            return;
        }

        $relations = HrmsEmployeeViewData::sectionRelations($sectionKey);
        if ($relations !== []) {
            $this->record->loadMissing($relations);
        }

        $this->readyViewSections[$sectionKey] = true;

        // Family Tree is nested under Personal information — keep both ready together.
        if ($sectionKey === 'personal') {
            $this->readyViewSections['family_tree'] = true;
        }
        if ($sectionKey === 'family_tree') {
            $personalRelations = HrmsEmployeeViewData::sectionRelations('personal');
            if ($personalRelations !== []) {
                $this->record->loadMissing($personalRelations);
            }
            $this->readyViewSections['personal'] = true;
        }
    }

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDisableAction::make()
                ->visible(fn (): bool => static::getResource()::canDelete($this->getRecord()))
                ->successNotification(null)
                ->after(function (): void {
                    HrmsEmployeeResource::flashDisableSuccess($this->getRecord());
                })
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
        $employee->loadMissing(HrmsEmployeeViewData::headerRelations());
        if (
            ! isset($employee->family_members_count)
            && ! isset($employee->postings_count)
        ) {
            HrmsEmployeeViewData::applyHeaderCounts($employee);
        }
        $resource = static::getResource();

        $editUrl = $resource::canEdit($employee)
            ? $resource::getUrl('edit', ['record' => $employee])
            : null;
        if (filled($editUrl) && filled($this->focusedViewSection)) {
            // Preserve section when View → Edit (maps training → education_training).
            $editModule = HrmsEmployeeModuleCatalog::editModuleKeyFromQuery($this->focusedViewSection)
                ?? (HrmsEmployeeModuleCatalog::isEditAccordionModule($this->focusedViewSection)
                    ? $this->focusedViewSection
                    : null);
            if ($editModule !== null) {
                $editUrl = HrmsEmployeeModuleCatalog::urlWithModule($editUrl, $editModule);
            }
        }

        return [
            'employee' => $employee,
            'breadcrumbLabel' => __('View Employee'),
            'headingName' => HrmsEmployeeViewData::headingName($employee),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Employee',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $editUrl,
            'focusedViewSection' => $this->focusedViewSection,
            'roleLabel' => HrmsEmployeeViewData::roleLabel($employee, includeOrderPrefix: false, includeBps: false),
            'placementSteps' => HrmsEmployeeViewData::placementSteps($employee),
            'wingLabel' => HrmsEmployeeViewData::wingLabel($employee),
            'upperHierarchyPath' => HrmsEmployeeViewData::upperHierarchyPath($employee),
            'upperHierarchySteps' => HrmsEmployeeViewData::upperHierarchySteps($employee),
            'placementPath' => HrmsEmployeeViewData::placementPath($employee),
        ];
    }
}
