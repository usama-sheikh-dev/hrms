<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Friendly labels for Livewire / Filament nested validation keys
 * so messages never show "data." or "trainingForm." prefixes.
 *
 * @phpstan-type AttributeMap array<string, string>
 */
final class HrmsValidationAttributes
{
    /**
     * @return AttributeMap
     */
    public static function all(): array
    {
        return array_merge(
            self::commonCatalogAttributes(),
            self::employeePersonalAttributes(),
            self::employeeModuleAttributes(),
        );
    }

    /**
     * @return AttributeMap
     */
    public static function commonCatalogAttributes(): array
    {
        return [
            'data.name' => __('Name'),
            'data.code' => __('Code'),
            'data.status' => __('Status'),
            'data.parentId' => __('Parent'),
            'data.officeScope' => __('Office type'),
            'data.cascadeWingId' => __('Wing'),
            'data.cascadeSectionId' => __('Section'),
            'data.employeeTypeId' => __('Employment type'),
            'data.employeeTypeCategory' => __('Employment type category'),
            'data.calculationBasis' => __('Calculation basis'),
            'data.payScaleGrade' => __('Pay scale grade'),
            'data.employeeTitle' => __('Employee title'),
            'data.employeeId' => __('Employee'),
            'data.attendanceDate' => __('Attendance date'),
            'data.checkInTime' => __('Check-in time'),
            'data.checkOutTime' => __('Check-out time'),
            'data.attendanceTypeId' => __('Attendance type'),
            'data.checkInNote' => __('Check-in note'),
            'data.checkOutNote' => __('Check-out note'),
            'data.leaveTypeId' => __('Leave type'),
            'data.startDate' => __('Start date'),
            'data.endDate' => __('End date'),
            'data.reason' => __('Reason'),
            'data.lfpSubType' => __('LFP sub-type'),
            'data.lfpOtherDetail' => __('LFP detail'),
            'data.exPakistanPurpose' => __('Ex-Pakistan purpose'),
            'data.supportingDocument' => __('Supporting document'),
            'data.document_file' => __('Document file'),
        ];
    }

    /**
     * @return AttributeMap
     */
    public static function employeePersonalAttributes(): array
    {
        return [
            'data.fullName' => __('Full Name'),
            'data.empNumber' => __('File Number'),
            'data.bioEmpId' => __('Employee ID'),
            'data.fatherName' => __("Father's Name"),
            'data.maritalStatus' => __('Marital Status'),
            'data.spouseName' => __('Spouse Name'),
            'data.spouseInService' => __('Whether Spouse Is In-Service'),
            'data.spouseDepartment' => __('Name of Department with City'),
            'data.email' => __('Personal Email Address'),
            'data.officialEmail' => __('Official Email Address (If any)'),
            'data.phone' => __('Mobile Number'),
            'data.officePhone' => __('Office Phone Number (If any)'),
            'data.emergencyContactNumber' => __('Emergency Contact Number'),
            'data.emergencyContactName' => __('Emergency Contact Name'),
            'data.emergencyContactRelationship' => __('Relationship'),
            'data.dualNationality' => __('Dual Nationality'),
            'data.dualNationalityCountry' => __('Name of the Country'),
            'data.cnic' => __('CNIC Number'),
            'data.passportNo' => __('Passport Number'),
            'data.dateOfBirth' => __('Date of Birth'),
            'data.domicileProvinceId' => __('Domicile Province'),
            'data.domicileDistrictId' => __('Domicile District'),
            'data.placeOfBirth' => __('Place of Birth'),
            'data.gender' => __('Gender'),
            'data.bloodGroup' => __('Blood Group'),
            'data.profilePhoto' => __('Profile Photo'),
            'data.chronicDisease' => __('Chronic Disease (If any)'),
            'data.address' => __('Residential/Postal Address'),
            'data.permanentAddress' => __('Permanent Address'),
            'data.bankBranchName' => __('Bank / Branch Name'),
            'data.accountNumberIban' => __('Account Number (IBAN)'),
            'data.accountTitle' => __('Title of Account'),
            'data.employeeTypeId' => __('Type of Employment'),
            'data.projectId' => __('Project Name'),
            'data.designationId' => __('Designation'),
            'data.payScaleGrade' => __('Pay Scale Grade'),
            'data.joiningDate' => __('Joining Date'),
            'data.governmentServiceEntryDate' => __('Date of Entry into Government Service'),
            'data.dateOfRetirement' => __('Date of Superannuation / Retirement'),
            'data.quotaId' => __('Quota'),
            'data.previousDepartmentName' => __('Parent Office / Previous Department'),
            'data.previousDesignationWithBps' => __('Designation in parent / previous department'),
            'data.parentOfficePayScale' => __('Pay scale in parent office'),
            'data.occupationalGroupCtp' => __('Occupational Group & CTP (If any)'),
            'data.initialDeputationPeriodMonths' => __('Initial deputation period (in months)'),
            'data.deputationCompletionDate' => __('Date of Completion of deputation period'),
            'data.firstTimePostingInNavttc' => __('Whether it is first time posting in NAVTTC?'),
            'data.deputationTermNumber' => __('If No (Term: 2nd, 3rd..)'),
            'data.deputationFileNo' => __('File No.'),
            'data.deputationExtensionYears' => __('Extension for further period of'),
            'data.deputationExtendedFrom' => __('Extended with effect from'),
            'data.deputationExpiryDate' => __('Date of Expiry of deputation period'),
            'data.initialContractPeriodMonths' => __('Initial contract period'),
        ];
    }

    /**
     * @return AttributeMap
     */
    public static function employeeModuleAttributes(): array
    {
        return [
            // Extension
            'extensionForm.startDate' => __('Start Date'),
            'extensionForm.endDate' => __('End Date'),
            'extensionForm.duration' => __('Duration'),

            // Promotion
            'promotionForm.promotionDate' => __('Promotion date'),
            'promotionForm.designationId' => __('New designation'),
            'promotionForm.payScaleGrade' => __('Pay scale (BPS)'),

            // Time Scale
            'timeScaleForm.effectiveDate' => __('Effective date'),
            'timeScaleForm.currentPayScaleGrade' => __('Current pay scale (BPS)'),
            'timeScaleForm.newPayScaleGrade' => __('Granted Time Scale (BPS)'),
            'timeScaleForm.remarks' => __('Remarks'),

            // Posting
            'postingForm.employeeTypeId' => __('Type of Employment'),
            'postingForm.projectId' => __('Project'),
            'postingForm.designationId' => __('Designation in NAVTTC'),
            'postingForm.officeScope' => __('Place of Posting'),
            'postingForm.orgRegionalOfficeId' => __('Regional Office'),
            'postingForm.orgSubOfficeId' => __('Sub Office'),
            'postingForm.orgWingId' => __('Wing'),
            'postingForm.directorId' => __('Section'),
            'postingForm.deputyDirectorId' => __('Sub Section 1'),
            'postingForm.assistantDirectorId' => __('Sub Section 2'),
            'postingForm.dateFrom' => __('Period From'),
            'postingForm.dateTo' => __('Period To'),
            'postingForm.duration' => __('Duration'),
            'postingForm.opsEnabled' => __('Own Pay Scale'),
            'postingForm.opsDesignationId' => __('OPS Designation'),
            'postingForm.opsPayScaleName' => __('OPS Pay Scale'),
            'postingForm.remarks' => __('Description'),

            // Service records
            'serviceRecordRows.*.sanctionedDesignation' => __('Designation'),
            'serviceRecordRows.*.workingAsDesignation' => __('Working as'),
            'serviceRecordRows.*.dateFrom' => __('From'),
            'serviceRecordRows.*.dateTo' => __('To'),

            // Disciplinary
            'disciplinaryForm.penaltyType' => __('Type of Penalty'),
            'disciplinaryForm.penalty' => __('Penalty'),
            'disciplinaryForm.dateOfPenalty' => __('Date of Penalty'),
            'disciplinaryForm.authority' => __('Authority'),
            'disciplinaryForm.remarks' => __('Remarks'),

            // Deputation
            'deputationForm.borrowingDepartment' => __('Borrowing department'),
            'deputationForm.payScale' => __('Pay scale'),
            'deputationForm.designation' => __('Designation'),
            'deputationForm.deputationPeriodYears' => __('Deputation Out Period'),
            'deputationForm.startDate' => __('Start Date'),
            'deputationForm.endDate' => __('End Date'),
            'deputationRows' => __('Deputation Out records'),
            'deputationRows.*.borrowingDepartment' => __('Borrowing department'),
            'deputationRows.*.payScale' => __('Pay scale'),
            'deputationRows.*.designation' => __('Designation'),
            'deputationRows.*.deputationPeriodYears' => __('Deputation Out Period'),
            'deputationRows.*.startDate' => __('Start Date'),
            'deputationRows.*.endDate' => __('End Date'),

            // Training
            'trainingForm.title' => __('Title'),
            'trainingForm.locationType' => __('Location Type'),
            'trainingRows.*.locationType' => __('Location Type'),
            'trainingForm.organizedBy' => __('Organized by'),
            'trainingForm.countryCity' => __('Country / City Name'),
            'trainingForm.dateFrom' => __('From'),
            'trainingForm.dateTo' => __('To'),

            // Education
            'educationForm.qualificationId' => __('Highest Qualification'),
            'educationForm.degreeName' => __('Name of Degree'),
            'educationSpecializationRows.*.name' => __('Specialization'),
            'educationTechnicalQualificationRows.*.name' => __('Technical qualification'),

            // Death case
            'deathCaseForm.dateOfDeath' => __('Date of death'),
            'deathCaseForm.placeOfDeath' => __('Place of death'),
            'deathCaseForm.deathCauseId' => __('Cause of death'),
            'deathCaseForm.deathCertificateNo' => __('Death certificate no.'),
            'deathCaseForm.intimationDate' => __('Intimation date'),
            'deathCaseForm.remarks' => __('Remarks'),
            'deathCaseDocumentFile' => __('Death certificate document'),

            // House requisition
            'houseRequisitionForm.typeOfAccommodation' => __('Type of accommodation'),
            'houseRequisitionForm.remainingPeriodOfDeputationService' => __('Remaining period of deputation/service'),
            'houseRequisitionForm.accommodationAllottedBy' => __('Accommodation allotted by'),
            'houseRequisitionForm.allottedAccommodationAddress' => __('Allotted accommodation address'),
            'houseRequisitionForm.standardRentRatePerMonth' => __('Standard rent rate per month'),
            'houseRequisitionForm.paidFromDate' => __('Paid from'),
            'houseRequisitionForm.paidToDate' => __('Paid to'),
            'houseRequisitionForm.hiringType' => __('Hiring type'),
            'houseRequisitionForm.nameOfOwner' => __('Name of owner'),
            'houseRequisitionForm.hiredHouseAddress' => __('Hired house address'),
            'houseRequisitionForm.periodOfLeaseAgreementYears' => __('Period of lease agreement'),
            'houseRequisitionForm.startDateOfLeaseAgreement' => __('Start date of lease'),
            'houseRequisitionForm.endDateOfLeaseAgreement' => __('End date of lease'),
            'houseRequisitionForm.hiringRate' => __('Hiring rate'),
            'houseRequisitionForm.hiringPaidFromDate' => __('Hiring paid from'),
            'houseRequisitionForm.hiringPaidToDate' => __('Hiring paid to'),
            'houseRequisitionForm.amountPaidForThePeriod' => __('Amount paid for the period'),

            // Medical reimbursement
            'medicalReimbursementForm.reimbursementAmount' => __('Re-imbursement Amount'),
            'medicalReimbursementForm.dateOfLatter' => __('Date of Latter'),
            'medicalReimbursementForm.natureOfTreatment' => __('Nature of Treatment'),
            'medicalReimbursementRows' => __('Medical reimbursements'),

            // Family members
            'familyMembers.*.name' => __('Family member name'),
            'familyMembers.*.relationship' => __('Relationship'),
            'familyMembers.*.dateOfBirth' => __('Date of birth'),
            'familyMembers.*.cnic' => __('CNIC Number'),

            // Inactive employee
            'inactiveForm.reasonId' => __('Inactive reason'),
            'inactiveForm.reasonOther' => __('Other reason'),
            'inactiveForm.inactiveDate' => __('Inactive date'),

            // Employment type change
            'employmentTypeChangeForm.employeeTypeId' => __('Type of Employment'),
            'employmentTypeChangeForm.joiningDate' => __('Joining Date'),
            'employmentTypeChangeForm.designationId' => __('Designation'),
            'employmentTypeChangeForm.initialContractPeriodMonths' => __('Initial contract period'),
            'employmentTypeChangeForm.projectId' => __('Project'),
            'employmentTypeChangeForm.payScaleGrade' => __('Pay Scale Grade'),
            'employmentTypeChangeForm.resourcePersonTermDays' => __('Term (days)'),
            'employmentTypeChangeForm.governmentServiceEntryDate' => __('Date of Entry into Government Service'),
            'employmentTypeChangeForm.quotaId' => __('Quota'),
            'employmentTypeChangeForm.initialDeputationPeriodMonths' => __('Initial deputation period'),
            'employmentTypeChangeForm.firstTimePostingInNavttc' => __('First time posting in NAVTTC'),
            'employmentTypeChangeForm.deputationTermNumber' => __('Deputation term'),
            'employmentTypeChangeForm.deputationFileNo' => __('File No.'),
        ];
    }
}
