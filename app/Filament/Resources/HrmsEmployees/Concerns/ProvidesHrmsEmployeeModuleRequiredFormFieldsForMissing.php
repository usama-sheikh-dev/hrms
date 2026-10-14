<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Support\HrmsHouseRequisitionOptions;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;

/**
 * Required-field maps for Edit Employee accordion modules (Alpine createHrmsTouchForm).
 */
trait ProvidesHrmsEmployeeModuleRequiredFormFieldsForMissing
{
    /**
     * Livewire property holding the module form array (null = special / repeater).
     */
    public function moduleFormWireDataKey(string $moduleKey): ?string
    {
        return match ($moduleKey) {
            'posting' => 'postingForm',
            'extension' => 'extensionForm',
            'death_case' => 'deathCaseForm',
            'disciplinary' => 'disciplinaryForm',
            'deputation' => 'deputationForm',
            'education' => 'educationForm',
            // Repeater uses extraRequiredChecks on $wire.trainingRows (not a single form array).
            'education_training' => null,
            'house_requisition' => 'houseRequisitionForm',
            'medical_reimbursement' => 'medicalReimbursementForm',
            default => null,
        };
    }

    /**
     * @return array<string, string> short field key => label
     */
    public function getRequiredModuleFormFieldsForMissing(string $moduleKey): array
    {
        return match ($moduleKey) {
            'posting' => $this->requiredPostingFormFieldsForMissing(),
            'extension' => [
                'startDate' => 'Start Date',
                'months' => 'Months',
                'endDate' => 'End Date',
            ],
            'death_case' => [
                'dateOfDeath' => 'Date of Death',
                'causeOfDeath' => 'Cause of Death',
            ],
            'disciplinary' => [
                'penaltyType' => 'Type of Penalty',
                'penalty' => 'Penalty',
                'dateOfPenalty' => 'Date of Penalty',
            ],
            'deputation' => $this->requiredDeputationFormFieldsForMissing(),
            'education' => [
                'qualificationId' => 'Highest Qualification',
                'degreeName' => 'Name of Degree',
            ],
            'education_training' => [],
            'house_requisition' => $this->requiredHouseRequisitionFormFieldsForMissing(),
            'medical_reimbursement' => [
                'reimbursementAmount' => 'Reimbursement Amount',
                'natureOfTreatment' => 'Nature of Treatment',
            ],
            'service_records', 'documents' => [],
            default => [],
        };
    }

    /**
     * Whether this module uses custom Alpine extraRequiredChecks (repeaters / at-least-one).
     */
    public function moduleFormUsesExtraRequiredChecks(string $moduleKey): bool
    {
        return in_array($moduleKey, ['service_records', 'documents', 'education_training'], true);
    }

    /**
     * @return array<string, string>
     */
    private function requiredPostingFormFieldsForMissing(): array
    {
        $fields = [
            'employeeTypeId' => 'Type of Employment',
            'designationId' => 'Designation in NAVTTC',
            'officeScope' => 'Place of Posting',
            'dateFrom' => 'Period From',
            // Scope-dependent — Alpine isFieldRequired toggles these after Place of Posting changes
            // (parent skipRender keeps this map from remorphing).
            'orgRegionalOfficeId' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? 'Regional Office',
            'orgSubOfficeId' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE] ?? 'Sub Office',
            'remarks' => 'Description',
        ];

        if (method_exists($this, 'postingUsesProjectPositions') && $this->postingUsesProjectPositions()) {
            $fields['projectId'] = 'Project Name';
        }

        if (method_exists($this, 'postingOrgLevelRequired')) {
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_WING)) {
                $fields['orgWingId'] = 'Wing';
            }
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SECTION)) {
                $fields['directorId'] = 'Director / Section';
            }
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_1)) {
                $fields['deputyDirectorId'] = 'Deputy Director';
            }
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_2)) {
                $fields['assistantDirectorId'] = 'Assistant Director';
            }
        }

        return $fields;
    }

    /**
     * @return array<string, string>
     */
    private function requiredDeputationFormFieldsForMissing(): array
    {
        return [
            'borrowingDepartment' => 'Borrowing department',
            'payScale' => 'Pay scale',
            'designation' => 'Designation',
            'deputationPeriodYears' => 'Deputation Period',
            'startDate' => 'Start Date',
            'endDate' => 'End Date',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function requiredHouseRequisitionFormFieldsForMissing(): array
    {
        $fields = [
            'typeOfAccommodation' => 'Type of Accommodation',
        ];

        $type = (string) ($this->houseRequisitionForm['typeOfAccommodation'] ?? '');
        if (HrmsHouseRequisitionOptions::isGovernmentOwned($type)) {
            $fields['accommodationAllottedBy'] = 'Accommodation Allotted By';
        } elseif (HrmsHouseRequisitionOptions::isHired($type)) {
            $fields['hiringType'] = 'Hiring Type';
        }

        return $fields;
    }
}
