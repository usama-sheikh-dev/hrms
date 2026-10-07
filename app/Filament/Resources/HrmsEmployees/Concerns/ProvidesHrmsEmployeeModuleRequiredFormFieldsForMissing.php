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
            'transfer' => 'transferForm',
            'death_case' => 'deathCaseForm',
            'disciplinary' => 'disciplinaryForm',
            'deputation' => 'deputationForm',
            'education' => 'educationForm',
            'education_training' => 'trainingForm',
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
                'chargeType' => 'Type of Charge',
                'chargeDesignationId' => 'Designation',
                'chargePeriod' => 'Charge Period',
                'chargePeriodFrom' => 'Period from',
                'chargePeriodTo' => 'Period To',
            ],
            'transfer' => [
                'effectiveDate' => 'Effective Date',
                'status' => 'Status',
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
            'education' => [],
            'education_training' => [
                'title' => 'Training Title',
            ],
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
        return in_array($moduleKey, ['education', 'transfer', 'service_records', 'documents'], true);
    }

    /**
     * @return array<string, string>
     */
    private function requiredPostingFormFieldsForMissing(): array
    {
        $fields = [
            'employeeTypeId' => 'Type of Employment',
            'designationId' => 'Designation',
            'dateFrom' => 'Joining Date / Period From',
        ];

        if (method_exists($this, 'postingUsesProjectPositions') && $this->postingUsesProjectPositions()) {
            $fields['projectId'] = 'Project Name';
        }

        if (method_exists($this, 'postingOrgLevelRequired')) {
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_WING)) {
                $fields['orgWingId'] = 'Wing';
            }
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SECTION)) {
                $fields['orgSectionId'] = 'Director / Section';
            }
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_1)) {
                $fields['orgSubSection1Id'] = 'Deputy Director';
            }
            if ($this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_2)) {
                $fields['orgSubSection2Id'] = 'Assistant Director';
            }
        }

        $scope = $this->postingForm['officeScope'] ?? null;
        if (HrmsOfficeScope::isAdminPool($scope)) {
            $fields['remarks'] = 'Description';
        }

        return $fields;
    }

    /**
     * @return array<string, string>
     */
    private function requiredDeputationFormFieldsForMissing(): array
    {
        $fields = [
            'parentOffice' => 'Parent Office',
            'borrowingDepartment' => 'Borrowing department',
            'parentOfficeDesignation' => 'Designation in parent office',
            'dateOfEntryIntoGovtService' => 'Date of Entry into Government Service',
            'initialDeputationPeriodYears' => 'Initial deputation period (in years)',
            'dateOfJoiningInNavttc' => 'Date of deputation',
            'dateOfCompletionOfDeputation' => 'Date of Completion of deputation period',
            'deputationAgainstDesignationId' => 'Deputation against the post of',
            'firstTimePostingInNavttc' => 'Whether it is first time posting in NAVTTC?',
            'deputationTermNumber' => 'If No (Term: 2nd, 3rd..)',
            'deputationFileNo' => 'File No.',
        ];

        return $fields;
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
