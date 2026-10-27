<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;

/**
 * Required-field maps for Alpine createHrmsTouchForm "Missing:" + disabled Save/Next.
 */
trait ProvidesHrmsEmployeeRequiredFormFieldsForMissing
{
    /**
     * @return array<string, string> field key => label
     */
    public function getRequiredPersonalFormFieldsForMissing(): array
    {
        return [
            'fullName' => 'Full Name',
            'empNumber' => 'File Number',
            'maritalStatus' => 'Marital Status',
            'email' => 'Personal Email Address',
            'phone' => 'Mobile Number',
            'emergencyContactNumber' => 'Emergency Contact Number',
            'cnic' => 'CNIC Number',
            'dateOfBirth' => 'Date of Birth',
            'domicileProvinceId' => 'Domicile Province',
            'gender' => 'Gender',
            'bloodGroup' => 'Blood Group',
            'address' => 'Residential/Postal Address',
            // Conditional — filtered client-side via isFieldRequired when not applicable.
            'spouseDepartment' => 'Name of Department with City',
            'dualNationalityCountry' => 'Name of the Country',
        ];
    }

    /**
     * Employment Detail required fields only (Edit accordion / Create employment tab subset).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredEmploymentFormFieldsForMissing(): array
    {
        $typeId = $this->data['employeeTypeId'] ?? null;
        $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
        $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
        $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
        $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
        $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);

        $fields = [
            'employeeTypeId' => 'Type of Employment',
        ];

        if (HrmsEmployeeForm::usesProjectDesignations($typeId)) {
            $fields['projectId'] = 'Project Name';
        }

        if ($isRegular || $isDeputation || $isContract || $isResource || $isShortTerm) {
            $fields['designationId'] = $isDeputation ? 'Deputation against the post of' : 'Designation';
            $fields['joiningDate'] = 'Date of joining in NAVTTC';
        }

        if ($isRegular) {
            $fields['governmentServiceEntryDate'] = 'Date of Entry into Government Service';
            $fields['quotaId'] = 'Quota';
            $fields['dateOfRetirement'] = 'Date of Superannuation / Retirement';
        }

        if ($isRegular || $isDeputation || $isContract || $isShortTerm) {
            $fields['payScaleGrade'] = $isDeputation ? 'Pay Scale in NAVTTC' : 'Pay Scale Grade';
        }

        if ($isDeputation) {
            $fields['previousDepartmentName'] = 'Parent Office';
            $fields['previousDesignationWithBps'] = 'Designation in parent office';
            $fields['governmentServiceEntryDate'] = 'Date of Entry into Government Service';
            $fields['dateOfRetirement'] = 'Date of Superannuation / Retirement';
            $fields['initialDeputationPeriodMonths'] = 'Initial deputation period (in months)';
            $fields['firstTimePostingInNavttc'] = 'Whether it is first time posting in NAVTTC?';
            // Always listed; Alpine isFieldRequired gates these when firstTimePostingInNavttc === 'no'.
            $fields['deputationTermNumber'] = 'If No (Term: 2nd, 3rd..)';
            $fields['deputationFileNo'] = 'File No.';
        }

        if ($isContract) {
            $fields['initialContractPeriodMonths'] = 'Initial Contract period (in months)';
        }

        return $fields;
    }

    /**
     * Full Create Save map: personal + employment.
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return array_merge(
            $this->getRequiredPersonalFormFieldsForMissing(),
            $this->getRequiredEmploymentFormFieldsForMissing(),
        );
    }
}
